<?php

namespace Database\Factories;

use App\Models\Place;
use App\Models\RestaurantSignatureDish;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestaurantSignatureDish>
 */
class RestaurantSignatureDishFactory extends Factory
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
            'name' => fake()->words(3, true),
            'price' => null,
        ];
    }
}
