<?php

namespace Tests\Unit\Repositories;

use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseProduct;
use App\Repositories\WarehouseProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarehouseProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private WarehouseProductRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new WarehouseProductRepository();
    }

    /** @test */
    public function test_get_by_warehouse_and_product_returns_correct_record(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product   = Product::factory()->create();

        WarehouseProduct::create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 100,
        ]);

        $result = $this->repo->getByWarehouseAndProduct($warehouse->id, $product->id);

        $this->assertNotNull($result);
        $this->assertEquals(100, $result->stock);
    }

    /** @test */
    public function test_get_by_warehouse_and_product_returns_null_if_not_found(): void
    {
        $result = $this->repo->getByWarehouseAndProduct(999, 999);

        $this->assertNull($result);
    }

    /** @test */
    public function test_update_stock_updates_correctly(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product   = Product::factory()->create();

        WarehouseProduct::create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 50,
        ]);

        $updated = $this->repo->updateStock($warehouse->id, $product->id, 75);

        $this->assertEquals(75, $updated->stock);
        $this->assertDatabaseHas('warehouse_products', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'stock'        => 75,
        ]);
    }

    /** @test */
    public function test_update_stock_throws_if_product_not_in_warehouse(): void
    {
        $this->expectException(ValidationException::class);

        $this->repo->updateStock(999, 999, 10);
    }
}
