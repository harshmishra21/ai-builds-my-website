<?php

namespace App\Services\Generation;

use App\Contracts\AiProvider;
use App\Models\Business;
use App\Models\Fact;
use Illuminate\Support\Collection;

class FactVerifier
{
    private const HYPE_PHRASES = [
        'best in city',
        'best in town',
        '#1',
        'number one',
        'award-winning',
        'award winning',
        'world-class',
        'guaranteed results',
    ];

    public function __construct(protected AiProvider $ai) {}

    /**
     * Compare generated section content against confirmed facts and return any flags
     * for unverified numbers, prices, emails, proper nouns, or forbidden claims.
     *
     * @param  array<string, mixed>  $content
     * @param  Collection<int, Fact>  $confirmedFacts
     * @return array<int, string>
     */
    public function verify(Business $business, string $sectionType, array $content, Collection $confirmedFacts): array
    {
        if (empty($content)) {
            return [];
        }

        $factsCorpus = $this->buildFactsCorpus($business, $confirmedFacts);
        $generatedText = $this->flattenContent($content);
        if (trim($generatedText) === '') {
            return [];
        }

        $flags = [];

        // 1. Verify all numeric tokens (2+ digits, prices, phones, years) exist in facts corpus
        if (preg_match_all('/\b\d[\d,.:\/\-]{1,}\b/', $generatedText, $numMatches)) {
            foreach (array_unique($numMatches[0]) as $numToken) {
                $normalizedNum = preg_replace('/\D+/', '', $numToken) ?? '';
                if (strlen($normalizedNum) < 2) {
                    continue;
                }
                $corpusDigits = preg_replace('/\D+/', '', $factsCorpus) ?? '';
                if (! str_contains($factsCorpus, $numToken) && ! str_contains($corpusDigits, $normalizedNum)) {
                    $flags[] = "Unverified number or amount \"{$numToken}\" not found in confirmed facts.";
                }
            }
        }

        // 2. Verify emails appear in facts corpus
        if (preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $generatedText, $emailMatches)) {
            foreach (array_unique($emailMatches[0]) as $email) {
                if (mb_stripos($factsCorpus, $email) === false) {
                    $flags[] = "Unverified email \"{$email}\" not found in confirmed facts.";
                }
            }
        }

        // 3. Check forbidden hype claims unless explicitly present in facts
        foreach (self::HYPE_PHRASES as $phrase) {
            if (mb_stripos($generatedText, $phrase) !== false && mb_stripos($factsCorpus, $phrase) === false) {
                $flags[] = "Unsupported superlative/claim \"{$phrase}\" detected.";
            }
        }

        // 4. Optional AI verifier pass when running against live Gemini
        if (! config('ai.mock', false)) {
            try {
                $aiResult = $this->ai->generateStructuredJson(
                    systemPrompt: 'You are a strict fact-consistency verifier. Compare generated website section text against confirmed business facts JSON. Flag ONLY concrete factual claims (numbers, prices, years, awards, proper nouns, locations, certifications) in the generated text that are NOT supported by the confirmed facts. Return JSON: {"flags": ["..."]}. Return {"flags": []} if consistent.',
                    userPrompt: json_encode([
                        'section_type' => $sectionType,
                        'confirmed_facts' => $confirmedFacts->map(fn (Fact $f) => ['id' => $f->id, 'key' => $f->key, 'value' => $f->value])->values()->all(),
                        'generated_content' => $content,
                    ], JSON_UNESCAPED_UNICODE),
                    purpose: 'fact_verification',
                    businessId: $business->id,
                    modelOverride: (string) config('ai.gemini.verifier_model')
                );

                foreach ((array) ($aiResult['flags'] ?? []) as $aiFlag) {
                    if (is_string($aiFlag) && trim($aiFlag) !== '') {
                        $flags[] = trim($aiFlag);
                    }
                }
            } catch (\Throwable) {
                // Rule-based flags already ran; never crash generation if optional verifier call fails.
            }
        }

        return array_values(array_unique($flags));
    }

    /**
     * @param  Collection<int, Fact>  $confirmedFacts
     */
    protected function buildFactsCorpus(Business $business, Collection $confirmedFacts): string
    {
        $parts = [$business->name, (string) $business->city];
        foreach ($confirmedFacts as $fact) {
            $parts[] = is_scalar($fact->value)
                ? (string) $fact->value
                : (string) json_encode($fact->value, JSON_UNESCAPED_UNICODE);
            if ($fact->source_excerpt) {
                $parts[] = $fact->source_excerpt;
            }
        }

        return implode("\n", $parts);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected function flattenContent(array $content): string
    {
        $chunks = [];
        array_walk_recursive($content, function ($val, $key) use (&$chunks) {
            if ($key === 'cta_link' || $key === 'map_link') {
                return;
            }
            if (is_scalar($val)) {
                $chunks[] = (string) $val;
            }
        });

        return implode(' ', $chunks);
    }
}
