<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'name' => 'Fertilizante',
                'price' => 20,
                'effect_type' => 'fertilizer',
                'duration_minutes' => null,
            ],
            [
                'name' => 'Agua especial',
                'price' => 15,
                'effect_type' => 'water',
                'duration_minutes' => null,
            ],
            [
                'name' => 'Protector solar',
                'price' => 30,
                'effect_type' => 'protection',
                'duration_minutes' => 1440,
            ],
        ];

        foreach ($items as $item) {
            Item::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
