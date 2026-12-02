<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_purchase_an_item(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
            'duration_minutes' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 2,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('total_price', 40)
            ->assertJsonPath('coins', 60)
            ->assertJsonPath('inventory_quantity', 2);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 60,
        ]);

        $this->assertDatabaseHas('purchases', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => 20,
            'total_price' => 40,
        ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_user_cannot_purchase_without_enough_coins(): void
    {
        $user = User::factory()->create(['coins' => 10]);
        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
            'duration_minutes' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 1,
        ]);

        $response->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 10,
        ]);

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('inventories', 0);
    }

    public function test_repeated_purchases_accumulate_inventory_quantity(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
            'duration_minutes' => null,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 2,
        ])->assertStatus(201);

        $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 1,
        ])->assertStatus(201);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseCount('purchases', 2);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 40,
        ]);
    }

    public function test_guest_cannot_purchase_items(): void
    {
        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
            'duration_minutes' => null,
        ]);

        $response = $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 1,
        ]);

        $response->assertUnauthorized();

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('inventories', 0);
    }

    public function test_user_can_only_see_own_inventory(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
            'duration_minutes' => null,
        ]);

        Inventory::create([
            'user_id' => $user1->id,
            'item_id' => $item->id,
            'quantity' => 3,
        ]);

        Inventory::create([
            'user_id' => $user2->id,
            'item_id' => $item->id,
            'quantity' => 5,
        ]);

        Sanctum::actingAs($user1);

        $response = $this->getJson('/api/inventory');

        $response->assertOk()
            ->assertJsonCount(1, 'inventory')
            ->assertJsonPath('inventory.0.quantity', 3)
            ->assertJsonPath('inventory.0.item.name', 'Fertilizante');
    }

    public function test_client_cannot_change_item_price_during_purchase(): void
    {
        $user = User::factory()->create(['coins' => 100]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 2,
            'price' => 1,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('unit_price', 20)
            ->assertJsonPath('total_price', 40)
            ->assertJsonPath('coins', 60);

        $this->assertDatabaseHas('purchases', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'unit_price' => 20,
            'total_price' => 40,
        ]);
    }

    public function test_purchase_rejects_invalid_quantities(): void
    {
        $user = User::factory()->create(['coins' => 100]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Sanctum::actingAs($user);

        foreach ([0, -1, 100, 'abc'] as $quantity) {
            $this->postJson("/api/items/{$item->id}/purchase", [
                'quantity' => $quantity,
            ])->assertUnprocessable();
        }

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 100,
        ]);

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('inventories', 0);
    }

    public function test_guest_cannot_view_inventory(): void
    {
        $response = $this->getJson('/api/inventory');

        $response->assertUnauthorized();
    }

    public function test_repeated_purchase_with_same_key_does_not_charge_twice(): void
    {
        $user = User::factory()->create(['coins' => 100]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Sanctum::actingAs($user);

        $headers = [
            'Idempotency-Key' => 'purchase-request-001',
        ];

        $firstResponse = $this->postJson(
            "/api/items/{$item->id}/purchase",
            ['quantity' => 2],
            $headers
        );

        $firstResponse->assertStatus(201)
            ->assertJsonPath('coins', 60)
            ->assertJsonPath('inventory_quantity', 2);

        $secondResponse = $this->postJson(
            "/api/items/{$item->id}/purchase",
            ['quantity' => 2],
            $headers
        );

        $secondResponse->assertStatus(201)
            ->assertExactJson($firstResponse->json());

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 60,
        ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('idempotency_keys', 1);
    }

    public function test_purchase_key_cannot_be_reused_with_different_quantity(): void
    {
        $user = User::factory()->create(['coins' => 100]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Sanctum::actingAs($user);

        $headers = [
            'Idempotency-Key' => 'purchase-request-002',
        ];

        $this->postJson(
            "/api/items/{$item->id}/purchase",
            ['quantity' => 2],
            $headers
        )->assertStatus(201);

        $this->postJson(
            "/api/items/{$item->id}/purchase",
            ['quantity' => 3],
            $headers
        )->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 60,
        ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('idempotency_keys', 1);
    }

    public function test_different_purchase_keys_allow_intentional_purchases(): void
    {
        $user = User::factory()->create(['coins' => 100]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'price' => 20,
            'effect_type' => 'fertilizer',
        ]);

        Sanctum::actingAs($user);

        $this->postJson(
            "/api/items/{$item->id}/purchase",
            ['quantity' => 2],
            ['Idempotency-Key' => 'purchase-request-003']
        )->assertStatus(201);

        $this->postJson(
            "/api/items/{$item->id}/purchase",
            ['quantity' => 1],
            ['Idempotency-Key' => 'purchase-request-004']
        )->assertStatus(201);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 40,
        ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseCount('purchases', 2);
        $this->assertDatabaseCount('idempotency_keys', 2);
    }
}
