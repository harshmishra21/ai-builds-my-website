<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\PublishedVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedVersion>
 */
class PublishedVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'version' => 1,
            'snapshot' => [
                'business' => ['name' => 'Demo Business', 'city' => 'Bengaluru', 'theme' => 'modern-light'],
                'sections' => [],
                'media' => [],
                'facts' => [],
            ],
            'published_at' => now(),
            'is_live' => true,
        ];
    }
}
