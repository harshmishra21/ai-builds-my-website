<?php

namespace App\Services\Generation;

use App\Contracts\AiProvider;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Section;
use Illuminate\Support\Collection;
use RuntimeException;

class SiteGenerator
{
    public function __construct(
        protected AiProvider $ai,
        protected FactVerifier $verifier
    ) {}

    /**
     * Generate all 9 website sections strictly from confirmed/user-provided facts.
     */
    public function generate(Business $business): void
    {
        if ($business->hasUnresolvedConflicts()) {
            throw new RuntimeException('Cannot generate website while fact conflicts remain unresolved.');
        }

        $confirmedFacts = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->get();

        [$factsByKey, $factIdsByKey] = $this->groupFacts($business, $confirmedFacts);
        $hasMedia = $business->media()->where('is_approved', true)->exists();
        $languageLabel = $business->language === 'hi' ? 'Hindi (हिन्दी)' : 'English';

        $systemPrompt = <<<PROMPT
You are a strictly factual website copywriter generating structured JSON sections for a local business website.
GOLDEN RULE: NEVER INVENT FACTS.
- Use ONLY facts present in the confirmed_facts JSON provided by the user.
- Forbidden: invented statistics, years founded, awards, testimonials, prices, addresses, phone numbers, team names, certifications, or hype claims like "best in city".
- Write all copy (headlines, titles, CTAs, descriptions) in {$languageLabel}.
- If a section lacks supporting data (for example: no prices -> pricing; no testimonials -> testimonials; no photos -> gallery; no services -> services), return "status": "missing" with empty items/body. Never insert placeholder or fake items.
- For each section, include "used_fact_ids" listing the integer IDs of the confirmed facts used in that section.
- Return JSON object {"sections": {"hero": {...}, "about": {...}, "services": {...}, "pricing": {...}, "gallery": {...}, "testimonials": {...}, "hours_location": {...}, "contact": {...}, "footer": {...}}}.
- Each section must have {"status": "generated|missing", "used_fact_ids": [int...], "content": {...}}.
PROMPT;

        $payload = [
            'business_name' => $business->name,
            'city' => $business->city,
            'language' => $business->language,
            'theme' => $business->theme,
            'has_uploaded_photos' => $hasMedia,
            'confirmed_facts' => $confirmedFacts->map(fn (Fact $f) => [
                'id' => $f->id,
                'key' => $f->key,
                'value' => $f->value,
            ])->values()->all(),
        ];

        $response = $this->ai->generateStructuredJson(
            systemPrompt: $systemPrompt,
            userPrompt: json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            purpose: 'site_generation',
            businessId: $business->id,
            context: [
                'business_name' => $business->name,
                'city' => $business->city,
                'language' => $business->language,
                'has_media' => $hasMedia,
                'facts_by_key' => $factsByKey,
                'fact_ids_by_key' => $factIdsByKey,
            ]
        );

        $rawSections = $response['sections'] ?? [];
        $validFactIds = $confirmedFacts->pluck('id')->all();

        foreach (Section::TYPES as $idx => $type) {
            $secPayload = $rawSections[$type] ?? ['status' => 'missing', 'used_fact_ids' => [], 'content' => []];
            $status = ($secPayload['status'] ?? 'missing') === 'generated'
                ? Section::STATUS_GENERATED
                : Section::STATUS_MISSING;

            $content = is_array($secPayload['content'] ?? null) ? $secPayload['content'] : [];
            $usedFactIds = array_values(array_intersect(
                array_map('intval', (array) ($secPayload['used_fact_ids'] ?? [])),
                $validFactIds
            ));

            // Hard guard: never allow gallery if user uploaded no photos, never allow pricing/testimonials without facts
            if ($type === 'gallery' && ! $hasMedia) {
                $status = Section::STATUS_MISSING;
            }
            if ($type === 'pricing' && empty($factsByKey['prices'])) {
                $status = Section::STATUS_MISSING;
                $content = ['title' => $content['title'] ?? 'Pricing & Menu', 'items' => []];
            }
            if ($type === 'testimonials' && empty($factsByKey['testimonials'])) {
                $status = Section::STATUS_MISSING;
                $content = ['title' => $content['title'] ?? 'Testimonials', 'items' => []];
            }

            $flags = $status === Section::STATUS_GENERATED
                ? $this->verifier->verify($business, $type, $content, $confirmedFacts)
                : [];

            $needsReview = count($flags) > 0;
            $finalStatus = $needsReview ? Section::STATUS_NEEDS_REVIEW : $status;

            $section = Section::updateOrCreate(
                ['business_id' => $business->id, 'type' => $type],
                [
                    'status' => $finalStatus,
                    'content' => $content,
                    'order' => $idx + 1,
                    'visible' => $status !== Section::STATUS_MISSING,
                    'used_fact_ids' => $usedFactIds,
                    'needs_review' => $needsReview,
                    'review_flags' => $flags,
                    'is_outdated' => false,
                ]
            );

            $section->recordVersion('Initial AI generation');
        }

        $business->update([
            'status' => $business->livePublishedVersion()->exists()
                ? Business::STATUS_PUBLISHED
                : Business::STATUS_READY,
        ]);
    }

    /**
     * @param  Collection<int, Fact>  $confirmedFacts
     * @return array{0: array<string, mixed>, 1: array<string, array<int, int>>}
     */
    public function groupFacts(Business $business, Collection $confirmedFacts): array
    {
        $byKey = ['name' => $business->name];
        if ($business->city) {
            $byKey['city'] = $business->city;
        }
        $idsByKey = [];

        foreach ($confirmedFacts as $fact) {
            $idsByKey[$fact->key][] = $fact->id;

            if (in_array($fact->key, ['services', 'prices', 'testimonials', 'team', 'certifications'], true)) {
                $existing = is_array($byKey[$fact->key] ?? null) ? $byKey[$fact->key] : [];
                $val = is_array($fact->value) ? $fact->value : [$fact->value];
                $byKey[$fact->key] = array_values(array_merge($existing, $val));
            } elseif (isset($byKey[$fact->key]) && in_array($fact->key, ['phone', 'email'], true) && $byKey[$fact->key] !== $fact->value) {
                // Multiple confirmed phones/emails ("Use both")
                $curr = is_array($byKey[$fact->key]) ? $byKey[$fact->key] : [$byKey[$fact->key]];
                $curr[] = is_scalar($fact->value) ? (string) $fact->value : json_encode($fact->value);
                $byKey[$fact->key] = array_values(array_unique($curr));
            } else {
                $byKey[$fact->key] = $fact->value;
            }
        }

        return [$byKey, $idsByKey];
    }
}
