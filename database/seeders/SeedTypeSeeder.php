<?php

namespace Database\Seeders;

use App\Models\SeedType;
use Illuminate\Database\Seeder;

class SeedTypeSeeder extends Seeder
{
    public function run(): void
    {
        SeedType::insert([
            [
                'name' => 'Roble',
                'cares_per_level' => 5,
                'harvest_reward' => 50,
            ],
            [
                'name' => 'Cerezo',
                'cares_per_level' => 4,
                'harvest_reward' => 70,
            ],
            [
                'name' => 'Pino',
                'cares_per_level' => 3,
                'harvest_reward' => 40,
            ],
        ]);
    }
}
