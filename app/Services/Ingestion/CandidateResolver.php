<?php

namespace App\Services\Ingestion;

use App\Models\Business;
use App\Models\Candidate;
use App\Models\Source;

class CandidateResolver
{
    public function __construct(protected WebSearchService $webSearch) {}

    /**
     * Discover candidate business listings so the user can pick the right business
     * when multiple businesses share a name (Edge Case A).
     *
     * @return array{candidates: \Illuminate\Database\Eloquent\Collection<int, Candidate>, city_needed: bool, search_note: ?string}
     */
    public function discover(Business $business): array
    {
        $business->candidates()->delete();

        $query = trim($business->name.' '.($business->city ?? ''));
        $search = $this->webSearch->search($query, 5);
        $rawResults = $search['results'];
        $searchNote = $search['reason'];

        // In MOCK_AI mode with no external search key, provide deterministic candidate fixtures
        // so duplicate-name disambiguation can be demonstrated offline.
        if (empty($rawResults) && config('ai.mock', false)) {
            $rawResults = $this->mockCandidatesFor($business);
            $searchNote = 'Using deterministic offline candidate matches (MOCK_AI=true).';
        }

        $cityMissingAndAmbiguous = empty(trim((string) $business->city)) && count($rawResults) > 1;

        foreach ($rawResults as $row) {
            Candidate::create([
                'business_id' => $business->id,
                'name' => (string) ($row['name'] ?: $business->name),
                'address' => $row['address'] ?? null,
                'category' => $row['category'] ?? null,
                'rating' => $row['rating'] ?? null,
                'link' => $row['link'] ?? null,
                'map_link' => $row['map_link'] ?? null,
                'data' => $row,
                'chosen' => false,
            ]);
        }

        return [
            'candidates' => $business->candidates()->get(),
            'city_needed' => $cityMissingAndAmbiguous,
            'search_note' => $searchNote,
        ];
    }

    /**
     * Record the user's chosen candidate (discarding unchosen candidates' data)
     * or record manual entry / "None of these".
     */
    public function selectCandidate(Business $business, ?Candidate $chosen, ?string $manualDetails = null, ?string $city = null): void
    {
        if ($city !== null && trim($city) !== '') {
            $business->city = trim($city);
        }

        // Reset previous candidate choice and remove previous search-candidate sources
        $business->candidates()->update(['chosen' => false]);
        $business->sources()->where('type', Source::TYPE_SEARCH)->delete();

        if ($chosen !== null && $chosen->business_id === $business->id) {
            $chosen->update(['chosen' => true]);
            $business->selected_candidate = $chosen->toArray();
            $business->save();

            // Discard unchosen candidates from DB to strictly isolate chosen candidate data
            $business->candidates()->where('id', '!=', $chosen->id)->delete();

            $lines = array_filter([
                'Business Name: '.$chosen->name,
                $chosen->category ? 'Category: '.$chosen->category : null,
                $chosen->address ? 'Address: '.$chosen->address : null,
                $chosen->rating ? 'Rating: '.$chosen->rating : null,
                $chosen->map_link ? 'Map Link: '.$chosen->map_link : null,
                ! empty($chosen->data['phone']) ? 'Phone: '.$chosen->data['phone'] : null,
                ! empty($chosen->data['hours']) ? 'Hours: '.$chosen->data['hours'] : null,
                ! empty($chosen->data['snippet']) ? $chosen->data['snippet'] : null,
            ]);

            Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_SEARCH,
                'label' => 'Verified Listing: '.$chosen->name,
                'url' => $chosen->link,
                'status' => Source::STATUS_DONE,
                'raw_text' => implode("\n", $lines),
                'meta' => $chosen->data,
            ]);

            return;
        }

        // User chose "None of these / Enter manually"
        $business->selected_candidate = null;
        $business->save();
        $business->candidates()->delete();

        if ($manualDetails !== null && trim($manualDetails) !== '') {
            Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_MANUAL,
                'label' => 'Manual business details',
                'status' => Source::STATUS_DONE,
                'raw_text' => trim($manualDetails),
            ]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function mockCandidatesFor(Business $business): array
    {
        $name = $business->name;
        $city = trim((string) $business->city);
        $altCity = $city !== '' ? $city : 'Pune';

        return [
            [
                'name' => $name,
                'address' => "18 MG Road, {$altCity}",
                'category' => 'Local Service & Studio',
                'rating' => '4.8 (112 reviews)',
                'link' => 'https://example.com/'.\Illuminate\Support\Str::slug($name).'-main',
                'map_link' => 'https://maps.google.com/?q='.urlencode("{$name} 18 MG Road {$altCity}"),
                'phone' => '+91 98200 11223',
                'hours' => 'Mon-Sat 9:30 AM - 7:30 PM',
                'snippet' => "{$name} located at 18 MG Road, {$altCity}.",
            ],
            [
                'name' => $name.' (West Branch)',
                'address' => '74 Link Road, Mumbai',
                'category' => 'Retail & Consultation',
                'rating' => '4.3 (41 reviews)',
                'link' => 'https://example.com/'.\Illuminate\Support\Str::slug($name).'-west',
                'map_link' => 'https://maps.google.com/?q='.urlencode("{$name} 74 Link Road Mumbai"),
                'phone' => '+91 98200 99887',
                'hours' => 'Daily 10:00 AM - 9:00 PM',
                'snippet' => "{$name} West Branch in Mumbai.",
            ],
        ];
    }
}
