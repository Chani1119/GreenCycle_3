<?php

namespace Tests\Feature;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TreeHarvestTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_harvest_own_mature_tree_and_receive_coins(): void
    {
        $user = User::factory()->create(['coins' => 0]);

        $seedType = SeedType::factory()->create([
            'harvest_reward' => 50,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'status' => 'MATURE',
            'level' => 10,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(200)
            ->assertJsonPath('reward', 50)
            ->assertJsonPath('coins', 50)
            ->assertJsonPath('tree.status', 'HARVESTED');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 50,
        ]);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'status' => 'HARVESTED',
        ]);

        $this->assertNotNull($tree->fresh()->harvested_at);
    }

    public function test_user_cannot_harvest_tree_that_is_not_mature(): void
    {
        $user = User::factory()->create(['coins' => 0]);
        $seedType = SeedType::factory()->create([
            'harvest_reward' => 50,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'status' => 'ACTIVE',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 0,
        ]);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'status' => 'ACTIVE',
        ]);
    }

    public function test_user_cannot_harvest_another_users_tree(): void
    {
        $user = User::factory()->create(['coins' => 0]);
        $anotherUser = User::factory()->create();
        $seedType = SeedType::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $anotherUser->id,
            'seed_type_id' => $seedType->id,
            'status' => 'MATURE',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(403);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 0,
        ]);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'status' => 'MATURE',
        ]);
    }

    public function test_tree_cannot_be_harvested_twice(): void
    {
        $user = User::factory()->create(['coins' => 0]);
        $seedType = SeedType::factory()->create([
            'harvest_reward' => 50,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'status' => 'MATURE',
        ]);

        Sanctum::actingAs($user);

        $firstResponse = $this->postJson("/api/trees/{$tree->id}/harvest");
        $firstResponse->assertStatus(200);

        $secondResponse = $this->postJson("/api/trees/{$tree->id}/harvest");
        $secondResponse->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 50,
        ]);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'status' => 'HARVESTED',
        ]);
    }
}
