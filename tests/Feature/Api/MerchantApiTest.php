<?php

namespace Tests\Feature\Api;

use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MerchantApiTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $keeper;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'keeper', 'guard_name' => 'web']);

        $this->manager = User::factory()->create();
        $this->manager->assignRole('manager');

        $this->keeper = User::factory()->create();
        $this->keeper->assignRole('keeper');
    }

    /** @test */
    public function test_manager_can_create_merchant(): void
    {
        $keeper = User::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/merchants', [
                'name'      => 'Toko Makmur',
                'address'   => 'Jl. Pasar No. 5',
                'phone'     => '02144445555',
                'keeper_id' => $keeper->id,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('merchants', ['name' => 'Toko Makmur']);
    }

    /** @test */
    public function test_manager_can_assign_product_to_merchant_and_warehouse_stock_is_deducted(): void
    {
        $keeper    = User::factory()->create();
        $merchant  = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $product   = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        // Stock warehouse = 100
        WarehouseProduct::create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 100,
        ]);

        // Assign 30 to merchant
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson("/api/merchants/{$merchant->id}/products", [
                'product_id'   => $product->id,
                'warehouse_id' => $warehouse->id,
                'stock'        => 30,
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['message' => 'Product assigned to merchant successfully']);

        // Warehouse should now have 70
        $this->assertDatabaseHas('warehouse_products', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 70,
        ]);

        // Merchant should have 30
        $this->assertDatabaseHas('merchant_products', [
            'merchant_id' => $merchant->id,
            'product_id'  => $product->id,
            'stock'       => 30,
        ]);
    }

    /** @test */
    public function test_assign_product_fails_if_insufficient_warehouse_stock(): void
    {
        $keeper    = User::factory()->create();
        $merchant  = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $product   = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        // Only 5 in warehouse
        WarehouseProduct::create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 5,
        ]);

        // Request 50 — should fail
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson("/api/merchants/{$merchant->id}/products", [
                'product_id'   => $product->id,
                'warehouse_id' => $warehouse->id,
                'stock'        => 50,
            ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function test_keeper_can_view_own_merchant(): void
    {
        $merchant = Merchant::factory()->create(['keeper_id' => $this->keeper->id]);

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson('/api/my-merchant');

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => $merchant->name]);
    }

    /** @test */
    public function test_keeper_gets_404_if_no_merchant_assigned(): void
    {
        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson('/api/my-merchant');

        $response->assertStatus(404);
    }

    /** @test */
    public function test_manager_can_list_all_merchants(): void
    {
        Merchant::factory()->count(3)->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/merchants');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_manager_can_remove_product_from_merchant(): void
    {
        $keeper    = User::factory()->create();
        $merchant  = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $product   = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        MerchantProduct::create([
            'merchant_id'  => $merchant->id,
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => 10,
        ]);

        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/merchants/{$merchant->id}/products/{$product->id}");

        $response->assertStatus(200);
    }
}
