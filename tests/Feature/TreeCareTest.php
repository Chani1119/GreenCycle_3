<?php

namespace Tests\Feature;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TreeCareTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_care_for_own_tree(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'progress' => 0,
            'health' => 80,
            'status' => 'ACTIVE',
            'next_care_at' => null,
        ]);

        Sanctum::actingAs($user);

        $time = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($time);

        try {
            $response = $this->postJson("/api/trees/{$tree->id}/care");

            $response->assertStatus(200);

            $response->assertJsonPath(
                'tree.next_care_at',
                $time->copy()->addMinutes(60)->toISOString()
            );

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'progress' => 1,
                'health' => 100,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_tree_cannot_be_cared_during_cooldown(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'level' => 0,
            'progress' => 0,
            'health' => 60,
            'status' => 'ACTIVE',
            'next_care_at' => null,
            'last_cared_at' => null,
        ]);

        Sanctum::actingAs($user);

        $firstResponse = $this->postJson("/api/trees/{$tree->id}/care");

        $firstResponse->assertStatus(200);

        $tree->refresh();

        // Guardamos los datos después del primer cuidado.
        $progress = $tree->progress;
        $health = $tree->health;
        $level = $tree->level;
        $nextCareAt = $tree->next_care_at;
        $lastCaredAt = $tree->last_cared_at;

        // Intentamos cuidar nuevamente durante el cooldown.
        $secondResponse = $this->postJson("/api/trees/{$tree->id}/care");

        $secondResponse->assertStatus(409);

        $tree->refresh();

        // Ningún dato debe haber cambiado.
        $this->assertSame($progress, $tree->progress);
        $this->assertSame($health, $tree->health);
        $this->assertSame($level, $tree->level);
        $this->assertEquals($nextCareAt, $tree->next_care_at);
        $this->assertEquals($lastCaredAt, $tree->last_cared_at);
    }

    public function test_tree_levels_up_after_five_cares(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'level' => 0,
            'progress' => 0,
            'health' => 100,
            'status' => 'ACTIVE',
            'next_care_at' => null,
        ]);

        Sanctum::actingAs($user);

        $time = Carbon::parse('2026-11-02 10:00:00');
        Carbon::setTestNow($time);

        try {
            for ($i = 0; $i < 5; $i++) {
                $response = $this->postJson("/api/trees/{$tree->id}/care");

                $response->assertStatus(200);

                $time = $time->copy()->addMinutes(61);
                Carbon::setTestNow($time);
            }

            $this->assertDatabaseHas('trees', [
                'id' => $tree->id,
                'level' => 1,
                'progress' => 0,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_tree_becomes_mature_at_level_ten(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'level' => 9,
            'progress' => 4,
            'health' => 100,
            'status' => 'ACTIVE',
            'next_care_at' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/trees/{$tree->id}/care");

        $response->assertStatus(200);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'level' => 10,
            'progress' => 0,
            'status' => 'MATURE',
        ]);
    }

    public function test_user_cannot_care_for_another_users_tree(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $anotherUser->id,
            'seed_type_id' => $seedType->id,
            'progress' => 0,
            'health' => 100,
            'status' => 'ACTIVE',
            'next_care_at' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/trees/{$tree->id}/care");

        $response->assertStatus(403);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'user_id' => $anotherUser->id,
            'progress' => 0,
        ]);
    }
}
