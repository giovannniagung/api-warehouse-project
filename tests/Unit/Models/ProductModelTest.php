<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Models\Product;
use App\Models\TransactionProduct;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_belongs_to_category(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create(['category_id' => $category->id]);

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($category->id, $product->category->id);
    }

    /** @test */
    public function test_belongs_to_many_warehouses_via_pivot(): void
    {
        $product   = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        WarehouseProduct::create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => 20,
        ]);

        $warehouses = $product->warehouses;

        $this->assertCount(1, $warehouses);
        $this->assertEquals(20, $warehouses->first()->pivot->stock);
    }

    /** @test */
    public function test_belongs_to_many_merchants_via_pivot(): void
    {
        $keeper   = User::factory()->create();
        $product  = Product::factory()->create();
        $merchant = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $warehouse = Warehouse::factory()->create();

        MerchantProduct::create([
            'product_id'   => $product->id,
            'merchant_id'  => $merchant->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => 5,
        ]);

        $merchants = $product->merchants;

        $this->assertCount(1, $merchants);
        $this->assertEquals(5, $merchants->first()->pivot->stock);
    }

    /** @test */
    public function test_thumbnail_accessor_returns_null_when_empty(): void
    {
        $product = Product::factory()->create(['thumbnail' => null]);

        $this->assertNull($product->thumbnail);
    }

    /** @test */
    public function test_soft_delete_works(): void
    {
        $product = Product::factory()->create();
        $id = $product->id;

        $product->delete();

        $this->assertSoftDeleted('products', ['id' => $id]);
        $this->assertNull(Product::find($id));
        $this->assertNotNull(Product::withTrashed()->find($id));
    }

    /** @test */
    public function test_get_warehouse_product_stock_sums_correctly(): void
    {
        $product    = Product::factory()->create();
        $warehouse1 = Warehouse::factory()->create();
        $warehouse2 = Warehouse::factory()->create();

        WarehouseProduct::create(['product_id' => $product->id, 'warehouse_id' => $warehouse1->id, 'stock' => 30]);
        WarehouseProduct::create(['product_id' => $product->id, 'warehouse_id' => $warehouse2->id, 'stock' => 20]);

        $this->assertEquals(50, $product->getWarehouseProductStock());
    }

    /** @test */
    public function test_get_merchant_product_stock_sums_correctly(): void
    {
        $product   = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $keeper1   = User::factory()->create();
        $keeper2   = User::factory()->create();
        $merchant1 = Merchant::factory()->create(['keeper_id' => $keeper1->id]);
        $merchant2 = Merchant::factory()->create(['keeper_id' => $keeper2->id]);

        MerchantProduct::create(['product_id' => $product->id, 'merchant_id' => $merchant1->id, 'warehouse_id' => $warehouse->id, 'stock' => 10]);
        MerchantProduct::create(['product_id' => $product->id, 'merchant_id' => $merchant2->id, 'warehouse_id' => $warehouse->id, 'stock' => 15]);

        $this->assertEquals(25, $product->getMerchantProductStock());
    }
}
