<?php

namespace Database\Factories;

use App\Models\MasterData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MasterData>
 */
class MasterDataFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(MasterData::CATEGORIES),
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
