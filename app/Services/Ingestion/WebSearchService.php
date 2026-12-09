<?php

namespace App\Services\Ingestion;

use Illuminate\Support\Facades\Http;
use Throwable;

class WebSearchService
{
    /**
     * Search the web using the configured provider (serper | tavily | google | none).
     * Degrades gracefully when no SEARCH_API_KEY is configured.
     *
     * @return array{skipped: bool, reason: ?string, results: array<int, array<string, mixed>>}
     */
    public function search(string $query, int $limit = 5): array
    {
        $provider = strtolower((string) config('ai.search.provider', 'none'));
        $apiKey = (string) config('ai.search.api_key');

        if ($provider === 'none' || $apiKey === '') {
            return [
                'skipped' => true,
                'reason' => 'Web search skipped (SEARCH_PROVIDER or SEARCH_API_KEY not configured). Using your uploaded files and links.',
                'results' => [],
            ];
        }

        try {
            $results = match ($provider) {
                'serper' => $this->searchSerper($query, $apiKey, $limit),
                'tavily' => $this->searchTavily($query, $apiKey, $limit),
                'google' => $this->searchGoogle($query, $apiKey, $limit),
                default => [],
            };

            return [
                'skipped' => false,
                'reason' => null,
                'results' => $results,
            ];
        } catch (Throwable $e) {
            return [
                'skipped' => true,
                'reason' => 'Web search temporarily unavailable: '.$e->getMessage(),
                'results' => [],
            ];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function searchSerper(string $query, string $apiKey, int $limit): array
    {
        $response = Http::timeout(12)
            ->withHeaders(['X-API-KEY' => $apiKey])
            ->post('https://google.serper.dev/search', [
                'q' => $query,
                'num' => $limit,
            ])
            ->throw()
            ->json();

        $results = [];
        foreach (data_get($response, 'places', []) as $place) {
            $results[] = [
                'name' => $place['title'] ?? '',
                'address' => $place['address'] ?? null,
                'category' => $place['category'] ?? null,
                'rating' => isset($place['rating']) ? "{$place['rating']} ({$place['ratingCount']})" : null,
                'link' => $place['website'] ?? null,
                'map_link' => isset($place['cid']) ? "https://maps.google.com/?cid={$place['cid']}" : null,
                'snippet' => $place['address'] ?? '',
                'phone' => $place['phoneNumber'] ?? null,
            ];
        }

        foreach (data_get($response, 'organic', []) as $item) {
            $results[] = [
                'name' => $item['title'] ?? '',
                'address' => null,
                'category' => null,
                'rating' => null,
                'link' => $item['link'] ?? null,
                'map_link' => null,
                'snippet' => $item['snippet'] ?? '',
                'phone' => null,
            ];
        }

        return array_slice($results, 0, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function searchTavily(string $query, string $apiKey, int $limit): array
    {
        $response = Http::timeout(12)
            ->post('https://api.tavily.com/search', [
                'api_key' => $apiKey,
                'query' => $query,
                'max_results' => $limit,
            ])
            ->throw()
            ->json();

        return collect(data_get($response, 'results', []))->map(fn ($item) => [
            'name' => $item['title'] ?? '',
            'address' => null,
            'category' => null,
            'rating' => null,
            'link' => $item['url'] ?? null,
            'map_link' => null,
            'snippet' => $item['content'] ?? '',
            'phone' => null,
        ])->take($limit)->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function searchGoogle(string $query, string $apiKey, int $limit): array
    {
        $cx = (string) config('ai.search.google_cx');
        if ($cx === '') {
            throw new \RuntimeException('SEARCH_GOOGLE_CX is required for Google Programmable Search.');
        }

        $response = Http::timeout(12)
            ->get('https://www.googleapis.com/customsearch/v1', [
                'key' => $apiKey,
                'cx' => $cx,
                'q' => $query,
                'num' => min($limit, 10),
            ])
            ->throw()
            ->json();

        return collect(data_get($response, 'items', []))->map(fn ($item) => [
            'name' => $item['title'] ?? '',
            'address' => null,
            'category' => null,
            'rating' => null,
            'link' => $item['link'] ?? null,
            'map_link' => null,
            'snippet' => $item['snippet'] ?? '',
            'phone' => null,
        ])->values()->all();
    }
}
