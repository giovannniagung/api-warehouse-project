<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WarehouseApiTest extends TestCase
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
    public function test_manager_can_create_warehouse(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/warehouses', [
                'name'    => 'Gudang Utama',
                'address' => 'Jl. Industri No. 1',
                'phone'   => '02112345678',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('warehouses', ['name' => 'Gudang Utama']);
    }

    /** @test */
    public function test_keeper_cannot_create_warehouse(): void
    {
        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/warehouses', [
                'name'    => 'Gudang Illegal',
                'address' => 'Jl. Test',
                'phone'   => '02199999999',
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_keeper_can_read_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson("/api/warehouses/{$warehouse->id}");

        $response->assertStatus(200);
    }

    /** @test */
    public function test_manager_can_attach_product_to_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product   = Product::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson("/api/warehouses/{$warehouse->id}/products", [
                'product_id' => $product->id,
                'stock'      => 50,
            ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['message' => 'Product attached successfully']);

        $this->assertDatabaseHas('warehouse_products', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 50,
        ]);
    }

    /** @test */
    public function test_manager_can_update_product_stock_in_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product   = Product::factory()->create();

        WarehouseProduct::create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 30,
        ]);

        $response = $this->actingAs($this->manager, 'sanctum')
            ->putJson("/api/warehouses/{$warehouse->id}/products/{$product->id}", [
                'stock' => 80,
            ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['message' => 'Stock updated successfully']);

        $this->assertDatabaseHas('warehouse_products', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 80,
        ]);
    }

    /** @test */
    public function test_manager_can_detach_product_from_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product   = Product::factory()->create();

        WarehouseProduct::create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 10,
        ]);

        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/warehouses/{$warehouse->id}/products/{$product->id}");

        $response->assertStatus(200);
    }

    /** @test */
    public function test_manager_can_list_warehouses(): void
    {
        Warehouse::factory()->count(3)->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/warehouses');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_manager_can_delete_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/warehouses/{$warehouse->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('warehouses', ['id' => $warehouse->id]);
    }

    /** @test */
    public function test_attach_product_validates_required_fields(): void
    {
        $warehouse = Warehouse::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson("/api/warehouses/{$warehouse->id}/products", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id', 'stock']);
    }
}
