<?php

namespace App\Services\Generation;

use App\Contracts\AiProvider;
use App\Models\Fact;
use App\Models\Section;
use App\Models\SectionVersion;

class SectionRegenerator
{
    public function __construct(
        protected AiProvider $ai,
        protected SiteGenerator $siteGenerator,
        protected FactVerifier $verifier
    ) {}

    public function regenerate(Section $section, ?string $instruction = null): Section
    {
        $business = $section->business;
        $confirmedFacts = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->get();

        [$factsByKey, $factIdsByKey] = $this->siteGenerator->groupFacts($business, $confirmedFacts);
        $hasMedia = $business->media()->where('is_approved', true)->exists();
        $languageLabel = $business->language === 'hi' ? 'Hindi (हिन्दी)' : 'English';

        // Snapshot current content before replacing so user can undo (last 5 versions)
        $section->recordVersion($instruction ?: 'Before regeneration');

        $systemPrompt = <<<PROMPT
You are regenerating ONE website section ("{$section->type}") strictly from confirmed business facts.
GOLDEN RULE: NEVER INVENT FACTS. Write copy in {$languageLabel}.
Optional user instruction: "{$instruction}". Follow the instruction ONLY without violating the golden rule.
Return strict JSON: {"status": "generated|missing", "used_fact_ids": [int...], "content": {...}}.
PROMPT;

        $payload = [
            'section_type' => $section->type,
            'current_content' => $section->content,
            'instruction' => $instruction,
            'language' => $business->language,
            'confirmed_facts' => $confirmedFacts->map(fn (Fact $f) => [
                'id' => $f->id,
                'key' => $f->key,
                'value' => $f->value,
            ])->values()->all(),
        ];

        $result = $this->ai->generateStructuredJson(
            systemPrompt: $systemPrompt,
            userPrompt: json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            purpose: 'section_regeneration',
            businessId: $business->id,
            context: [
                'section_type' => $section->type,
                'instruction' => $instruction,
                'business_name' => $business->name,
                'city' => $business->city,
                'language' => $business->language,
                'has_media' => $hasMedia,
                'facts_by_key' => $factsByKey,
                'fact_ids_by_key' => $factIdsByKey,
            ]
        );

        $status = ($result['status'] ?? 'generated') === 'generated'
            ? Section::STATUS_GENERATED
            : Section::STATUS_MISSING;
        $content = is_array($result['content'] ?? null) ? $result['content'] : ($section->content ?? []);
        $validFactIds = $confirmedFacts->pluck('id')->all();
        $usedFactIds = array_values(array_intersect(
            array_map('intval', (array) ($result['used_fact_ids'] ?? [])),
            $validFactIds
        ));

        $flags = $status === Section::STATUS_GENERATED
            ? $this->verifier->verify($business, $section->type, $content, $confirmedFacts)
            : [];
        $needsReview = count($flags) > 0;

        $section->update([
            'status' => $needsReview ? Section::STATUS_NEEDS_REVIEW : $status,
            'content' => $content,
            'visible' => $status !== Section::STATUS_MISSING,
            'used_fact_ids' => $usedFactIds,
            'needs_review' => $needsReview,
            'review_flags' => $flags,
            'is_outdated' => false,
        ]);

        return $section->fresh();
    }

    public function undo(Section $section): bool
    {
        /** @var SectionVersion|null $latest */
        $latest = $section->versions()->orderByDesc('version')->first();
        if (! $latest) {
            return false;
        }

        $section->update([
            'content' => $latest->content,
            'used_fact_ids' => $latest->used_fact_ids ?? [],
            'is_outdated' => false,
            'status' => Section::STATUS_GENERATED,
        ]);

        $latest->delete();

        return true;
    }
}
