<?php

namespace Database\Factories;

use App\Models\Place;
use App\Models\RestaurantOperatingHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestaurantOperatingHour>
 */
class RestaurantOperatingHourFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'place_id' => Place::factory()->state(['type' => 'restaurant']),
            'day_of_week' => fake()->numberBetween(0, 6),
            'opens_at' => '09:00:00',
            'closes_at' => '17:00:00',
            'is_closed' => false,
            'is_twenty_four_hours' => false,
        ];
    }
}
