<?php

namespace Database\Factories;

use App\Models\SeedType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TreeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'seed_type_id' => SeedType::factory(),
            'name' => fake()->word(),
            'level' => 0,
            'health' => 100,
            'progress' => 0,
            'status' => 'ACTIVE',
            'next_care_at' => null,
            'last_decay_at' => null,
            'last_cared_at' => null,
            'harvested_at' => null,
        ];
    }
}
