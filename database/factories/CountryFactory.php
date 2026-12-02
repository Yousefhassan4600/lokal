<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => [
                'ar' => fake()->country(),
                'en' => fake()->country(),
            ],
            'code' => fake()->unique()->countryCode(),
            'dial' => '+'.fake()->unique()->numberBetween(1, 999),
            'num_phone_digits' => fake()->numberBetween(7, 12),
            'is_active' => true,
        ];
    }
}
