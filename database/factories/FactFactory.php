<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fact>
 */
class FactFactory extends Factory
{
    public function definition(): array
    {
        $val = fake()->phoneNumber();

        return [
            'business_id' => Business::factory(),
            'key' => 'phone',
            'value' => $val,
            'source_id' => Source::factory(),
            'source_excerpt' => 'Call us at '.$val,
            'confidence' => Fact::CONFIDENCE_HIGH,
            'status' => Fact::STATUS_CONFIRMED,
        ];
    }
}
