<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\AiLog;

/**
 * Deterministic offline AI provider used when MOCK_AI=true and in automated tests.
 * Strictly extracts only patterns present in the supplied source text or builds
 * sections solely from confirmed fact IDs without inventing details.
 */
class MockAiProvider implements AiProvider
{
    public function generateStructuredJson(
        string $systemPrompt,
        string $userPrompt,
        string $purpose,
        ?int $businessId = null,
        ?array $responseSchema = null,
        ?string $modelOverride = null,
        array $context = []
    ): array {
        $startedAt = microtime(true);

        $result = match ($purpose) {
            'fact_extraction' => $this->mockFactExtraction((string) ($context['source_text'] ?? $userPrompt)),
            'site_generation' => $this->mockSiteGeneration($context),
            'section_regeneration' => $this->mockSectionRegeneration($context),
            'fact_verification' => $this->mockFactVerification($context),
            default => [],
        };

        AiLog::create([
            'business_id' => $businessId,
            'purpose' => $purpose,
            'model' => 'mock-gemini-deterministic',
            'prompt_hash' => hash('sha256', $systemPrompt."\n".$userPrompt),
            'tokens' => 250,
            'input_tokens' => 150,
            'output_tokens' => 100,
            'latency_ms' => max(1, (int) round((microtime(true) - $startedAt) * 1000)),
            'status' => 'success',
            'created_at' => now(),
        ]);

        return $result;
    }

    public function ocrFile(string $absolutePath, string $mimeType, ?int $businessId = null): string
    {
        AiLog::create([
            'business_id' => $businessId,
            'purpose' => 'vision_ocr',
            'model' => 'mock-gemini-vision',
            'prompt_hash' => hash('sha256', $absolutePath),
            'tokens' => 90,
            'input_tokens' => 50,
            'output_tokens' => 40,
            'latency_ms' => 5,
            'status' => 'success',
            'created_at' => now(),
        ]);

        $filename = basename($absolutePath);

        return "OCR Text from {$filename}. Contact: +91 98111 22334. Hours: Mon-Sat 10:00 AM - 8:00 PM. Service: Consultation INR 500.";
    }

    /**
     * Deterministically parse facts that explicitly appear in the supplied text,
     * always attaching verbatim excerpts from the text itself.
     *
     * @return array{facts: array<int, array<string, mixed>>}
     */
    protected function mockFactExtraction(string $text): array
    {
        $facts = [];

        // Extract phone numbers verbatim
        if (preg_match_all('/(\+?\d[\d\s\-]{7,16}\d)/', $text, $phoneMatches)) {
            foreach (array_unique($phoneMatches[1]) as $phone) {
                $phoneTrim = trim($phone);
                $excerpt = $this->findLineContaining($text, $phoneTrim) ?? $phoneTrim;
                $facts[] = [
                    'key' => 'phone',
                    'value' => $phoneTrim,
                    'source_excerpt' => $excerpt,
                    'confidence' => 'high',
                ];
            }
        }

        // Extract emails verbatim
        if (preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $text, $emailMatches)) {
            foreach (array_unique($emailMatches[0]) as $email) {
                $facts[] = [
                    'key' => 'email',
                    'value' => $email,
                    'source_excerpt' => $this->findLineContaining($text, $email) ?? $email,
                    'confidence' => 'high',
                ];
            }
        }

        // Extract hours lines
        if (preg_match('/(?:hours|open|timing|timings)\s*[:\-]?\s*([^\n.]{4,80})/i', $text, $m)) {
            $excerpt = $this->findLineContaining($text, trim($m[0])) ?? trim($m[0]);
            $facts[] = [
                'key' => 'hours',
                'value' => trim($m[1]),
                'source_excerpt' => $excerpt,
                'confidence' => 'high',
            ];
        }

        // Extract address lines
        if (preg_match('/(?:address|located at|location)\s*[:\-]?\s*([^\n]{5,120})/i', $text, $m)) {
            $val = rtrim(trim($m[1]), '.');
            $facts[] = [
                'key' => 'address',
                'value' => $val,
                'source_excerpt' => $this->findLineContaining($text, $val) ?? trim($m[0]),
                'confidence' => 'high',
            ];
        }

        // Extract explicit price lines (Item: Currency Amount or Currency Amount)
        $prices = [];
        $priceExcerpts = [];
        if (preg_match_all('/([A-Za-z][A-Za-z0-9 &\-\/]{2,45})\s*[:\-]\s*((?:INR|Rs\.?|USD|\$|₹|EUR|€)\s?\d[\d,]*(?:\.\d{1,2})?)/i', $text, $pm, PREG_SET_ORDER)) {
            foreach ($pm as $match) {
                $prices[] = [
                    'item' => trim($match[1]),
                    'price' => trim($match[2]),
                ];
                $priceExcerpts[] = trim($match[0]);
            }
        }
        if (! empty($prices)) {
            $facts[] = [
                'key' => 'prices',
                'value' => $prices,
                'source_excerpt' => $priceExcerpts[0],
                'confidence' => 'high',
            ];
        }

        // Extract services
        if (preg_match('/(?:services|offerings|menu)\s*[:\-]\s*([^\n]{4,180})/i', $text, $m)) {
            $rawList = array_values(array_filter(array_map('trim', explode(',', rtrim($m[1], '.')))));
            if (! empty($rawList)) {
                $facts[] = [
                    'key' => 'services',
                    'value' => $rawList,
                    'source_excerpt' => trim($m[0]),
                    'confidence' => 'medium',
                ];
            }
        }

        // Extract description from first descriptive sentence
        $lines = preg_split('/\r?\n/', trim($text)) ?: [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (mb_strlen($trimmed) >= 24 && ! str_starts_with(strtolower($trimmed), 'phone:') && ! str_starts_with(strtolower($trimmed), 'address:')) {
                $facts[] = [
                    'key' => 'description',
                    'value' => $trimmed,
                    'source_excerpt' => $trimmed,
                    'confidence' => 'medium',
                ];
                break;
            }
        }

        return ['facts' => $facts];
    }

    /**
     * Build multi-section JSON strictly from confirmed facts provided in $context['facts'].
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    protected function mockSiteGeneration(array $context): array
    {
        $factsByKey = $context['facts_by_key'] ?? [];
        $factIdsByKey = $context['fact_ids_by_key'] ?? [];
        $language = (string) ($context['language'] ?? 'en');
        $hasMedia = (bool) ($context['has_media'] ?? false);

        $name = (string) ($factsByKey['name'] ?? $context['business_name'] ?? 'Business');
        $city = (string) ($factsByKey['city'] ?? $context['city'] ?? '');
        $description = (string) ($factsByKey['description'] ?? '');
        $tagline = (string) ($factsByKey['tagline'] ?? ($city !== '' ? "{$name} in {$city}" : $name));

        $ids = fn (array $keys): array => collect($keys)
            ->flatMap(fn ($k) => $factIdsByKey[$k] ?? [])
            ->unique()
            ->values()
            ->all();

        $isHi = $language === 'hi';

        $sections = [];

        $sections['hero'] = [
            'status' => 'generated',
            'used_fact_ids' => $ids(['name', 'tagline', 'description', 'city']),
            'content' => [
                'headline' => $name,
                'subheadline' => $description !== '' ? $description : $tagline,
                'cta_text' => $isHi ? 'संपर्क करें' : 'Get in Touch',
                'cta_link' => '#contact',
            ],
        ];

        $sections['about'] = $description !== ''
            ? [
                'status' => 'generated',
                'used_fact_ids' => $ids(['name', 'description', 'city', 'year_founded']),
                'content' => [
                    'title' => $isHi ? 'हमारे बारे में' : 'About Us',
                    'body' => $description,
                ],
            ]
            : [
                'status' => 'missing',
                'used_fact_ids' => [],
                'content' => ['title' => $isHi ? 'हमारे बारे में' : 'About Us', 'body' => ''],
            ];

        $services = $factsByKey['services'] ?? null;
        if (is_array($services) && count($services) > 0) {
            $items = collect($services)->map(function ($srv) {
                if (is_array($srv)) {
                    return [
                        'name' => (string) ($srv['name'] ?? $srv['item'] ?? reset($srv) ?? ''),
                        'description' => (string) ($srv['description'] ?? ''),
                    ];
                }

                return ['name' => (string) $srv, 'description' => ''];
            })->filter(fn ($i) => $i['name'] !== '')->values()->all();

            $sections['services'] = [
                'status' => count($items) > 0 ? 'generated' : 'missing',
                'used_fact_ids' => $ids(['services']),
                'content' => [
                    'title' => $isHi ? 'हमारी सेवाएं' : 'Our Services',
                    'items' => $items,
                ],
            ];
        } else {
            $sections['services'] = [
                'status' => 'missing',
                'used_fact_ids' => [],
                'content' => ['title' => $isHi ? 'हमारी सेवाएं' : 'Our Services', 'items' => []],
            ];
        }

        $prices = $factsByKey['prices'] ?? null;
        if (is_array($prices) && count($prices) > 0) {
            $items = collect($prices)->map(function ($row) {
                if (is_array($row)) {
                    return [
                        'item' => (string) ($row['item'] ?? $row['name'] ?? ''),
                        'price' => (string) ($row['price'] ?? ''),
                    ];
                }

                return ['item' => (string) $row, 'price' => ''];
            })->filter(fn ($i) => $i['item'] !== '')->values()->all();

            $sections['pricing'] = [
                'status' => count($items) > 0 ? 'generated' : 'missing',
                'used_fact_ids' => $ids(['prices']),
                'content' => [
                    'title' => $isHi ? 'मूल्य सूची' : 'Pricing & Menu',
                    'items' => $items,
                ],
            ];
        } else {
            $sections['pricing'] = [
                'status' => 'missing',
                'used_fact_ids' => [],
                'content' => ['title' => $isHi ? 'मूल्य सूची' : 'Pricing & Menu', 'items' => []],
            ];
        }

        $sections['gallery'] = [
            'status' => $hasMedia ? 'generated' : 'missing',
            'used_fact_ids' => [],
            'content' => [
                'title' => $isHi ? 'फोटो गैलरी' : 'Gallery',
                'subtitle' => $hasMedia ? ($isHi ? 'हमारी तस्वीरें' : 'Photos provided by the business') : '',
            ],
        ];

        $testimonials = $factsByKey['testimonials'] ?? null;
        if (is_array($testimonials) && count($testimonials) > 0) {
            $sections['testimonials'] = [
                'status' => 'generated',
                'used_fact_ids' => $ids(['testimonials']),
                'content' => [
                    'title' => $isHi ? 'ग्राहक समीक्षा' : 'Testimonials',
                    'items' => $testimonials,
                ],
            ];
        } else {
            $sections['testimonials'] = [
                'status' => 'missing',
                'used_fact_ids' => [],
                'content' => ['title' => $isHi ? 'ग्राहक समीक्षा' : 'Testimonials', 'items' => []],
            ];
        }

        $hours = (string) ($factsByKey['hours'] ?? '');
        $address = (string) ($factsByKey['address'] ?? '');
        $mapLink = (string) ($factsByKey['map_link'] ?? ($address !== '' ? 'https://maps.google.com/?q='.urlencode($address) : ''));

        $sections['hours_location'] = ($hours !== '' || $address !== '')
            ? [
                'status' => 'generated',
                'used_fact_ids' => $ids(['hours', 'address', 'city', 'map_link']),
                'content' => [
                    'title' => $isHi ? 'समय और पता' : 'Hours & Location',
                    'hours' => $hours,
                    'address' => $address,
                    'map_link' => $mapLink,
                ],
            ]
            : [
                'status' => 'missing',
                'used_fact_ids' => [],
                'content' => ['title' => $isHi ? 'समय और पता' : 'Hours & Location', 'hours' => '', 'address' => '', 'map_link' => ''],
            ];

        $phone = $factsByKey['phone'] ?? '';
        $email = $factsByKey['email'] ?? '';
        $whatsapp = $factsByKey['whatsapp'] ?? '';
        $socials = array_filter([
            'instagram' => $factsByKey['social_instagram'] ?? null,
            'facebook' => $factsByKey['social_facebook'] ?? null,
            'linkedin' => $factsByKey['social_linkedin'] ?? null,
            'x' => $factsByKey['social_x'] ?? null,
            'youtube' => $factsByKey['social_youtube'] ?? null,
        ]);

        $hasContact = $phone !== '' || $email !== '' || $whatsapp !== '' || ! empty($socials);
        $sections['contact'] = [
            'status' => $hasContact ? 'generated' : 'missing',
            'used_fact_ids' => $ids(['phone', 'email', 'whatsapp', 'social_instagram', 'social_facebook', 'social_linkedin', 'social_x', 'social_youtube']),
            'content' => [
                'title' => $isHi ? 'संपर्क करें' : 'Contact Us',
                'phone' => is_array($phone) ? implode(', ', $phone) : (string) $phone,
                'email' => is_array($email) ? implode(', ', $email) : (string) $email,
                'whatsapp' => (string) $whatsapp,
                'socials' => $socials,
            ],
        ];

        $sections['footer'] = [
            'status' => 'generated',
            'used_fact_ids' => $ids(['name', 'city']),
            'content' => [
                'copyright' => $city !== '' ? "{$name} · {$city}" : $name,
            ],
        ];

        return ['sections' => $sections];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    protected function mockSectionRegeneration(array $context): array
    {
        $site = $this->mockSiteGeneration($context);
        $type = (string) ($context['section_type'] ?? 'hero');
        $instruction = trim((string) ($context['instruction'] ?? ''));

        $section = $site['sections'][$type] ?? [
            'status' => 'missing',
            'used_fact_ids' => [],
            'content' => [],
        ];

        if ($instruction !== '' && isset($section['content']['subheadline']) && stripos($instruction, 'shorter') !== false) {
            $section['content']['subheadline'] = mb_substr((string) $section['content']['subheadline'], 0, 70);
        }

        return $section;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{flags: array<int, string>}
     */
    protected function mockFactVerification(array $context): array
    {
        return ['flags' => []];
    }

    protected function findLineContaining(string $text, string $needle): ?string
    {
        if ($needle === '') {
            return null;
        }
        $lines = preg_split('/\r?\n/', $text) ?: [];
        foreach ($lines as $line) {
            if (mb_stripos($line, $needle) !== false) {
                return mb_substr(trim($line), 0, 260);
            }
        }

        return null;
    }
}
