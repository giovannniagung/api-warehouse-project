<?php

namespace Tests\Unit\Repositories;

use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\MerchantProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MerchantProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private MerchantProductRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new MerchantProductRepository();
    }

    private function createMerchantProductData(): array
    {
        $keeper    = User::factory()->create();
        $merchant  = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $product   = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        return compact('keeper', 'merchant', 'product', 'warehouse');
    }

    /** @test */
    public function test_get_by_merchant_and_product_returns_correct_record(): void
    {
        ['merchant' => $merchant, 'product' => $product, 'warehouse' => $warehouse]
            = $this->createMerchantProductData();

        MerchantProduct::create([
            'merchant_id'  => $merchant->id,
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => 25,
        ]);

        $result = $this->repo->getByMerchantAndProduct($merchant->id, $product->id);

        $this->assertNotNull($result);
        $this->assertEquals(25, $result->stock);
        $this->assertEquals($merchant->id, $result->merchant_id);
        $this->assertEquals($product->id, $result->product_id);
    }

    /** @test */
    public function test_get_by_merchant_and_product_returns_null_if_not_found(): void
    {
        $result = $this->repo->getByMerchantAndProduct(999, 999);

        $this->assertNull($result);
    }

    /** @test */
    public function test_create_persists_merchant_product(): void
    {
        ['merchant' => $merchant, 'product' => $product, 'warehouse' => $warehouse]
            = $this->createMerchantProductData();

        $result = $this->repo->create([
            'merchant_id'  => $merchant->id,
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => 15,
        ]);

        $this->assertDatabaseHas('merchant_products', [
            'merchant_id' => $merchant->id,
            'product_id'  => $product->id,
            'stock'       => 15,
        ]);
        $this->assertEquals(15, $result->stock);
    }

    /** @test */
    public function test_update_stock_updates_correctly(): void
    {
        ['merchant' => $merchant, 'product' => $product, 'warehouse' => $warehouse]
            = $this->createMerchantProductData();

        MerchantProduct::create([
            'merchant_id'  => $merchant->id,
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => 10,
        ]);

        $updated = $this->repo->updateStock($merchant->id, $product->id, 30);

        $this->assertEquals(30, $updated->stock);
        $this->assertDatabaseHas('merchant_products', [
            'merchant_id' => $merchant->id,
            'product_id'  => $product->id,
            'stock'       => 30,
        ]);
    }

    /** @test */
    public function test_update_stock_throws_if_product_not_found_in_merchant(): void
    {
        $this->expectException(ValidationException::class);

        $this->repo->updateStock(999, 999, 10);
    }
}
