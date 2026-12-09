<?php

namespace App\Services\Facts;

use App\Models\Business;
use App\Models\Fact;
use App\Models\FactConflict;

class ConflictDetector
{
    /**
     * Detect keys where active sources disagree and mark them conflicting
     * unless the user has already resolved that key.
     *
     * @return array<int, string> Conflicting keys
     */
    public function detect(Business $business): array
    {
        $factsByKey = $business->facts()
            ->where('status', '!=', Fact::STATUS_REJECTED)
            ->get()
            ->groupBy('key');

        $conflictingKeys = [];

        foreach ($factsByKey as $key => $facts) {
            // Do not create conflicts for composite array lists like prices/services/testimonials
            if (in_array($key, ['services', 'prices', 'testimonials', 'team', 'certifications'], true)) {
                continue;
            }

            $existingResolution = FactConflict::query()
                ->where('business_id', $business->id)
                ->where('key', $key)
                ->whereNotNull('resolved_at')
                ->first();

            if ($existingResolution !== null) {
                continue;
            }

            $distinctNormalized = $facts
                ->map(fn (Fact $f) => $this->normalizeValue($key, $f->value))
                ->filter(fn (string $v) => $v !== '')
                ->unique()
                ->values();

            if ($distinctNormalized->count() > 1) {
                $conflictingKeys[] = $key;

                Fact::query()
                    ->whereIn('id', $facts->pluck('id'))
                    ->update(['status' => Fact::STATUS_CONFLICTING]);

                FactConflict::updateOrCreate(
                    ['business_id' => $business->id, 'key' => $key],
                    ['resolved_at' => null]
                );
            }
        }

        return $conflictingKeys;
    }

    public function normalizeValue(string $key, mixed $value): string
    {
        $str = is_scalar($value) ? (string) $value : json_encode($value);
        $str = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $str)));

        if (in_array($key, ['phone', 'whatsapp'], true)) {
            $digits = preg_replace('/\D+/', '', $str) ?? '';
            if ($digits !== '') {
                return substr($digits, -10);
            }
        }

        return $str;
    }
}
