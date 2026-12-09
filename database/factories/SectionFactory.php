<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'type' => 'hero',
            'status' => Section::STATUS_GENERATED,
            'content' => [
                'headline' => 'Demo Business Headline',
                'subheadline' => 'Verified subheadline from facts.',
                'cta_text' => 'Call Now',
                'cta_link' => '#contact',
            ],
            'order' => 1,
            'visible' => true,
            'used_fact_ids' => [],
            'needs_review' => false,
            'review_flags' => [],
            'is_outdated' => false,
        ];
    }
}
