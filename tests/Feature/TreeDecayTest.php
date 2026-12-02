<?php

namespace Tests\Feature;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TreeDecayTest extends TestCase
{
    use RefreshDatabase;

    public function test_tree_loses_twenty_health_points_per_minute(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'health' => 100,
            'status' => 'ACTIVE',
            'last_decay_at' => null,
        ]);

        $time = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($time);

        try {
            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 80,
            ]);

            // Ejecutar otra vez en el mismo minuto no debe reducir la salud.
            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 80,
            ]);

            // Avanzar un minuto permite un nuevo deterioro.
            Carbon::setTestNow($time->copy()->addMinute());

            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 60,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_tree_dies_when_health_reaches_zero(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'health' => 20,
            'status' => 'ACTIVE',
            'last_decay_at' => null,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));

        try {
            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 0,
                'status' => 'DEAD',
            ]);

            // Un árbol muerto ya no debe deteriorarse.
            Carbon::setTestNow(now()->addMinute());

            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 0,
                'status' => 'DEAD',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_solar_protection_prevents_decay_until_it_expires(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'health' => 100,
            'status' => 'ACTIVE',
            'last_decay_at' => null,
        ]);

        $item = Item::create([
            'name' => 'Protector solar',
            'price' => 30,
            'effect_type' => 'protection',
            'duration_minutes' => 2,
        ]);

        $time = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($time);

        try {
            ActiveEffect::create([
                'tree_id' => $tree->id,
                'item_id' => $item->id,
                'starts_at' => $time,
                'expires_at' => $time->copy()->addMinutes(2),
                'status' => true,
            ]);

            // Mientras el protector está activo, no pierde salud.
            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 100,
            ]);

            // Sigue protegido un minuto después.
            Carbon::setTestNow($time->copy()->addMinute());

            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 100,
            ]);

            // Al expirar el protector, vuelve el deterioro.
            Carbon::setTestNow($time->copy()->addMinutes(2));

            $this->artisan('trees:decay')->assertExitCode(0);

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'health' => 80,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
