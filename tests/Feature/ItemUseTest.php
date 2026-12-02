<?php

namespace Tests\Feature;

use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemUseTest extends TestCase
{
    use RefreshDatabase;

    public function test_fertilizer_increases_tree_progress(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create([
            'cares_per_level' => 5,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'progress' => 2,
        ]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
            'duration_minutes' => null,
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertOk()
            ->assertJsonPath('tree.progress', 3)
            ->assertJsonPath('remaining_quantity', 1);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'progress' => 3,
        ]);
    }

    public function test_fertilizer_can_level_up_tree(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create([
            'cares_per_level' => 3,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'level' => 0,
            'progress' => 2,
        ]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertOk()
            ->assertJsonPath('tree.level', 1)
            ->assertJsonPath('tree.progress', 0);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'level' => 1,
            'progress' => 0,
        ]);
    }

    public function test_water_recovers_tree_health_without_exceeding_100(): void
    {
        $user = User::factory()->create();
        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 90,
        ]);

        $item = Item::create([
            'name' => 'Agua especial',
            'price' => 15,
            'effect_type' => 'water',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertOk()
            ->assertJsonPath('tree.health', 100)
            ->assertJsonPath('remaining_quantity', 0);
    }

    public function test_protection_creates_active_effect(): void
    {
        $user = User::factory()->create();
        $tree = Tree::factory()->create([
            'user_id' => $user->id,
        ]);

        $item = Item::create([
            'name' => 'Protector solar',
            'price' => 30,
            'effect_type' => 'protection',
            'duration_minutes' => 1440,
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertOk()
            ->assertJsonPath('remaining_quantity', 0);

        $this->assertDatabaseHas('active_effects', [
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'status' => true,
        ]);

        $effect = ActiveEffect::where('tree_id', $tree->id)->first();

        $this->assertNotNull($effect->expires_at);
        $this->assertTrue($effect->expires_at->greaterThan(now()));
    }

    public function test_user_cannot_use_item_without_inventory_quantity(): void
    {
        $user = User::factory()->create();
        $tree = Tree::factory()->create([
            'user_id' => $user->id,
        ]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertStatus(409);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'progress' => 0,
        ]);

        $this->assertDatabaseCount('active_effects', 0);
    }

    public function test_user_cannot_use_item_on_another_users_tree(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $item = Item::create([
            'name' => 'Agua especial',
            'price' => 15,
            'effect_type' => 'water',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_user_cannot_use_item_on_dead_tree(): void
    {
        $user = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'status' => 'DEAD',
        ]);

        $item = Item::create([
            'name' => 'Agua especial',
            'price' => 15,
            'effect_type' => 'water',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertStatus(409);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_user_cannot_use_item_on_harvested_tree(): void
    {
        $user = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'status' => 'HARVESTED',
        ]);

        $item = Item::create([
            'name' => 'Agua especial',
            'price' => 15,
            'effect_type' => 'water',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertStatus(409);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_guest_cannot_use_items(): void
    {
        $user = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
        ]);

        $item = Item::create([
            'name' => 'Agua especial',
            'price' => 15,
            'effect_type' => 'water',
        ]);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertUnauthorized();
    }

    public function test_unknown_item_effect_is_not_consumed(): void
    {
        $user = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
        ]);

        $item = Item::create([
            'name' => 'Artículo desconocido',
            'price' => 10,
            'effect_type' => 'unknown',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertStatus(422);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_using_new_protection_deactivates_previous_protection(): void
    {
        $user = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
        ]);

        $item = Item::create([
            'name' => 'Protector solar',
            'price' => 30,
            'effect_type' => 'protection',
            'duration_minutes' => 1440,
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        $previousEffect = ActiveEffect::create([
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHours(23),
            'status' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use"
        );

        $response->assertOk();

        $this->assertDatabaseHas('active_effects', [
            'id' => $previousEffect->id,
            'status' => false,
        ]);

        $this->assertDatabaseCount('active_effects', 2);

        $this->assertDatabaseHas('active_effects', [
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'status' => true,
        ]);
    }

    public function test_repeated_item_use_with_same_key_only_applies_effect_once(): void
    {
        $user = User::factory()->create();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'progress' => 0,
        ]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        Sanctum::actingAs($user);

        $headers = [
            'Idempotency-Key' => 'fertilizer-request-001',
        ];

        $firstResponse = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use",
            [],
            $headers
        );

        $firstResponse->assertOk()
            ->assertJsonPath('tree.progress', 1)
            ->assertJsonPath('remaining_quantity', 1);

        $secondResponse = $this->postJson(
            "/api/trees/{$tree->id}/items/{$item->id}/use",
            [],
            $headers
        );

        $secondResponse->assertOk()
            ->assertExactJson($firstResponse->json());

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'progress' => 1,
        ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->assertDatabaseCount('idempotency_keys', 1);
    }

    public function test_idempotency_key_cannot_be_reused_for_another_tree(): void
    {
        $user = User::factory()->create();

        $firstTree = Tree::factory()->create([
            'user_id' => $user->id,
            'progress' => 0,
        ]);

        $secondTree = Tree::factory()->create([
            'user_id' => $user->id,
            'progress' => 0,
        ]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        Sanctum::actingAs($user);

        $headers = [
            'Idempotency-Key' => 'fertilizer-request-002',
        ];

        $this->postJson(
            "/api/trees/{$firstTree->id}/items/{$item->id}/use",
            [],
            $headers
        )->assertOk();

        $this->postJson(
            "/api/trees/{$secondTree->id}/items/{$item->id}/use",
            [],
            $headers
        )->assertStatus(409);

        $this->assertDatabaseHas('trees', [
            'id' => $firstTree->id,
            'progress' => 1,
        ]);

        $this->assertDatabaseHas('trees', [
            'id' => $secondTree->id,
            'progress' => 0,
        ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->assertDatabaseCount('idempotency_keys', 1);
    }
}
