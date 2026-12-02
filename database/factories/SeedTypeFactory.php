<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SeedTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'cares_per_level' => 5,
            'harvest_reward' => 10,
        ];
    }
}
