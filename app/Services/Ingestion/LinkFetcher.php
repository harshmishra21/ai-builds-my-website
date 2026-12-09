<?php

namespace App\Services\Ingestion;

use App\Models\Fact;
use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;

class LinkFetcher
{
    private const BLOCKED_SOCIAL_HOSTS = [
        'instagram.com' => ['name' => 'Instagram', 'fact_key' => 'social_instagram'],
        'instagr.am' => ['name' => 'Instagram', 'fact_key' => 'social_instagram'],
        'facebook.com' => ['name' => 'Facebook', 'fact_key' => 'social_facebook'],
        'fb.com' => ['name' => 'Facebook', 'fact_key' => 'social_facebook'],
        'linkedin.com' => ['name' => 'LinkedIn', 'fact_key' => 'social_linkedin'],
        'twitter.com' => ['name' => 'X (Twitter)', 'fact_key' => 'social_x'],
        'x.com' => ['name' => 'X (Twitter)', 'fact_key' => 'social_x'],
    ];

    /**
     * Fetch and extract readable content from a link source with SSRF protection
     * and social login-wall detection.
     */
    public function fetch(Source $source): Source
    {
        $url = trim((string) $source->url);
        $source->update(['status' => Source::STATUS_RUNNING, 'error_message' => null]);

        // Always record user-provided social/website URL as a fact even if scraping is blocked.
        $this->storeUrlFact($source, $url);

        if (! $this->isValidHttpUrl($url)) {
            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => 'Invalid URL format. Please enter a full http:// or https:// link.',
            ]);

            return $source->fresh();
        }

        if (! $this->isSafePublicUrl($url)) {
            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => 'Blocked unsafe or private/internal network address.',
            ]);

            return $source->fresh();
        }

        $socialPlatform = $this->detectSocialPlatform($url);

        try {
            $result = $this->requestWithSafeRedirects($url);
        } catch (Throwable $e) {
            if ($socialPlatform !== null) {
                return $this->markBlocked($source, $socialPlatform['name']);
            }

            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => 'Could not reach link: '.$e->getMessage(),
            ]);

            return $source->fresh();
        }

        $statusCode = $result['status'];
        $body = $result['body'];

        if (in_array($statusCode, [401, 403, 429], true) || $this->looksLikeLoginOrCaptchaWall($body)) {
            $platformName = $socialPlatform['name'] ?? parse_url($url, PHP_URL_HOST) ?? 'This website';

            return $this->markBlocked($source, $platformName, $statusCode);
        }

        if ($statusCode >= 400) {
            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => "Site returned HTTP {$statusCode}. Check the URL or paste its details manually.",
            ]);

            return $source->fresh();
        }

        $parsed = $this->extractReadableText($body, $url);

        if ($parsed['text'] === '' && $socialPlatform !== null) {
            return $this->markBlocked($source, $socialPlatform['name'], $statusCode);
        }

        if ($parsed['text'] === '') {
            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => 'No readable text found on this page (it may require JavaScript or login).',
            ]);

            return $source->fresh();
        }

        $source->update([
            'status' => Source::STATUS_DONE,
            'raw_text' => $parsed['text'],
            'meta' => array_merge($source->meta ?? [], $parsed['meta']),
        ]);

        return $source->fresh();
    }

    public function isValidHttpUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && $host !== '';
    }

    /**
     * SSRF guard: ensure host does not resolve to private, loopback, or reserved IPs.
     */
    public function isSafePublicUrl(string $url): bool
    {
        if (! $this->isValidHttpUrl($url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = trim($host, '[]');

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $this->isPublicIp($host);
        }

        $ips = @gethostbynamel($host);
        if (! is_array($ips) || count($ips) === 0) {
            // Allow unresolvable hosts to fail at HTTP layer only if not explicitly private,
            // except in strict SSRF check block when DNS fails unless mocked in tests.
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (! is_array($records) || count($records) === 0) {
                return true;
            }
            foreach ($records as $rec) {
                $ip = $rec['ip'] ?? $rec['ipv6'] ?? null;
                if ($ip && ! $this->isPublicIp($ip)) {
                    return false;
                }
            }

            return true;
        }

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                return false;
            }
        }

        return true;
    }

    public function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * @return array{status: int, body: string}
     */
    protected function requestWithSafeRedirects(string $url): array
    {
        $timeout = (int) config('ai.fetcher.timeout', 12);
        $maxBytes = (int) config('ai.fetcher.max_bytes', 2097152);
        $maxRedirects = (int) config('ai.fetcher.max_redirects', 3);

        $currentUrl = $url;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $response = Http::timeout($timeout)
                ->withOptions([
                    'allow_redirects' => false,
                ])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; AIBuildsMyWebsiteBot/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])
                ->get($currentUrl);

            $status = $response->status();

            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                $location = $response->header('Location');
                if (! $location) {
                    break;
                }
                $nextUrl = $this->resolveRedirectUrl($currentUrl, $location);
                if (! $this->isSafePublicUrl($nextUrl)) {
                    throw new \RuntimeException('Redirect target blocked by SSRF policy.');
                }
                $currentUrl = $nextUrl;
                continue;
            }

            $body = (string) $response->body();
            if (strlen($body) > $maxBytes) {
                $body = substr($body, 0, $maxBytes);
            }

            return [
                'status' => $status,
                'body' => $body,
            ];
        }

        throw new \RuntimeException('Too many redirects while fetching URL.');
    }

    protected function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = str_starts_with($location, '/') ? $location : '/'.$location;

        return "{$scheme}://{$host}{$port}{$path}";
    }

    /**
     * @return array{name: string, fact_key: string}|null
     */
    public function detectSocialPlatform(string $url): ?array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        foreach (self::BLOCKED_SOCIAL_HOSTS as $domain => $info) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return $info;
            }
        }

        return null;
    }

    protected function looksLikeLoginOrCaptchaWall(string $html): bool
    {
        $lower = strtolower($html);
        $signals = [
            'log in to instagram',
            'login • instagram',
            'you must log in to continue',
            'log into facebook',
            'authwall',
            'linkedin.com/uas/login',
            'g-recaptcha',
            'hcaptcha',
            'cf-turnstile',
            'verify you are human',
            'enable javascript and cookies to continue',
        ];

        foreach ($signals as $signal) {
            if (str_contains($lower, $signal)) {
                return true;
            }
        }

        return false;
    }

    protected function markBlocked(Source $source, string $platformName, ?int $statusCode = null): Source
    {
        $friendlyMessage = "{$platformName} doesn't allow automatic reading. Paste your bio / about text here instead, or upload a screenshot.";

        $source->update([
            'status' => Source::STATUS_BLOCKED,
            'error_message' => $friendlyMessage,
            'meta' => array_merge($source->meta ?? [], [
                'blocked_platform' => $platformName,
                'http_status' => $statusCode,
            ]),
        ]);

        return $source->fresh();
    }

    protected function storeUrlFact(Source $source, string $url): void
    {
        $platform = $this->detectSocialPlatform($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $key = $platform['fact_key'] ?? (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')
            ? 'social_youtube'
            : ((str_contains($host, 'google.') && str_contains(strtolower($url), 'maps')) || str_contains($host, 'goo.gl')
                ? 'map_link'
                : 'website'));

        if ($url === '') {
            return;
        }

        Fact::query()->updateOrCreate(
            [
                'business_id' => $source->business_id,
                'key' => $key,
                'source_id' => $source->id,
            ],
            [
                'value' => $url,
                'source_excerpt' => $url,
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_USER_PROVIDED,
            ]
        );
    }

    /**
     * @return array{text: string, meta: array<string, mixed>}
     */
    public function extractReadableText(string $html, string $url): array
    {
        $crawler = new Crawler($html, $url);

        $title = '';
        $metaDescription = '';
        $jsonLdBlocks = [];

        try {
            $titleNode = $crawler->filter('title');
            if ($titleNode->count() > 0) {
                $title = trim($titleNode->first()->text());
            }
        } catch (Throwable) {
        }

        try {
            $descNode = $crawler->filter('meta[name="description"], meta[property="og:description"]');
            if ($descNode->count() > 0) {
                $metaDescription = trim((string) $descNode->first()->attr('content'));
            }
        } catch (Throwable) {
        }

        try {
            $crawler->filter('script[type="application/ld+json"]')->each(function (Crawler $node) use (&$jsonLdBlocks) {
                $raw = trim($node->text());
                if ($raw !== '') {
                    $jsonLdBlocks[] = $raw;
                }
            });
        } catch (Throwable) {
        }

        // Remove scripts/styles before reading visible body text
        $cleanedHtml = preg_replace('/<(script|style|noscript|svg)[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        $bodyCrawler = new Crawler($cleanedHtml, $url);
        $visibleText = '';

        try {
            $bodyNode = $bodyCrawler->filter('body');
            $rawVisible = $bodyNode->count() > 0 ? $bodyNode->text() : $bodyCrawler->text();
            $visibleText = trim((string) preg_replace('/\s+/', ' ', $rawVisible));
        } catch (Throwable) {
            $visibleText = trim((string) preg_replace('/\s+/', ' ', strip_tags($cleanedHtml)));
        }

        $chunks = array_filter([
            $title !== '' ? "Page Title: {$title}" : null,
            $metaDescription !== '' ? "Meta Description: {$metaDescription}" : null,
            ! empty($jsonLdBlocks) ? "Structured JSON-LD:\n".implode("\n", $jsonLdBlocks) : null,
            $visibleText !== '' ? mb_substr($visibleText, 0, 20000) : null,
        ]);

        return [
            'text' => implode("\n\n", $chunks),
            'meta' => [
                'title' => $title,
                'meta_description' => $metaDescription,
                'json_ld_count' => count($jsonLdBlocks),
            ],
        ];
    }
}
