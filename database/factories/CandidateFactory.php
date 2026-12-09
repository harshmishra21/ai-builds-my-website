<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Candidate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidate>
 */
class CandidateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'name' => fake()->company(),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'category' => 'Local Business',
            'rating' => '4.6 (84)',
            'link' => 'https://example.com/listing',
            'map_link' => 'https://maps.google.com/?q='.urlencode(fake()->address()),
            'data' => [],
            'chosen' => false,
        ];
    }
}
