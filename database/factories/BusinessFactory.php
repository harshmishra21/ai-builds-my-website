<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();
        $city = fake()->city();

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'city' => $city,
            'slug' => Business::generateUniqueSlug($name, $city),
            'status' => Business::STATUS_DRAFT,
            'language' => 'en',
            'theme' => 'modern-light',
            'selected_candidate' => null,
            'show_footer_badge' => true,
            'progress_state' => null,
        ];
    }
}
