<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'type' => Source::TYPE_MANUAL,
            'label' => 'Manual entry',
            'url' => null,
            'original_filename' => null,
            'mime_type' => null,
            'path' => null,
            'file_hash' => null,
            'status' => Source::STATUS_DONE,
            'error_message' => null,
            'raw_text' => fake()->paragraph(),
            'meta' => null,
        ];
    }
}
