<?php

namespace Tests\Unit\Services;

use App\Repositories\MerchantProductRepository;
use App\Repositories\MerchantRepository;
use App\Repositories\WarehouseProductRepository;
use App\Services\MerchantProductService;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class MerchantProductServiceTest extends TestCase
{
    private MerchantProductService $service;
    private MockInterface $merchantProductRepo;
    private MockInterface $warehouseProductRepo;
    private MockInterface $merchantRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantProductRepo  = Mockery::mock(MerchantProductRepository::class);
        $this->warehouseProductRepo = Mockery::mock(WarehouseProductRepository::class);
        $this->merchantRepo         = Mockery::mock(MerchantRepository::class);

        $this->service = new MerchantProductService(
            $this->merchantProductRepo,
            $this->warehouseProductRepo,
            $this->merchantRepo
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function test_assign_product_deducts_warehouse_stock(): void
    {
        $warehouseProduct = (object) ['stock' => 50];

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->with(1, 5)
            ->andReturn($warehouseProduct);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(2, 5)
            ->andReturn(null); // not yet assigned

        // Warehouse stock should be reduced: 50 - 10 = 40
        $this->warehouseProductRepo->shouldReceive('updateStock')
            ->with(1, 5, 40)
            ->once();

        $newRecord = (object) ['id' => 1, 'stock' => 10];
        $this->merchantProductRepo->shouldReceive('create')
            ->with(['warehouse_id' => 1, 'product_id' => 5, 'merchant_id' => 2, 'stock' => 10])
            ->once()
            ->andReturn($newRecord);

        $result = $this->service->assignProductToMerchant([
            'warehouse_id' => 1,
            'product_id'   => 5,
            'merchant_id'  => 2,
            'stock'        => 10,
        ]);

        $this->assertNotNull($result);
    }

    /** @test */
    public function test_assign_product_throws_if_insufficient_warehouse_stock(): void
    {
        $warehouseProduct = (object) ['stock' => 5];

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->with(1, 5)
            ->andReturn($warehouseProduct);

        $this->expectException(ValidationException::class);

        $this->service->assignProductToMerchant([
            'warehouse_id' => 1,
            'product_id'   => 5,
            'merchant_id'  => 2,
            'stock'        => 20, // request 20, only 5 available
        ]);
    }

    /** @test */
    public function test_assign_product_throws_if_product_already_exists_in_merchant(): void
    {
        $warehouseProduct = (object) ['stock' => 50];
        $existingRecord   = (object) ['id' => 99, 'stock' => 10];

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->andReturn($warehouseProduct);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->andReturn($existingRecord); // already exists

        $this->expectException(ValidationException::class);

        $this->service->assignProductToMerchant([
            'warehouse_id' => 1,
            'product_id'   => 5,
            'merchant_id'  => 2,
            'stock'        => 10,
        ]);
    }

    /** @test */
    public function test_update_stock_increase_deducts_from_warehouse(): void
    {
        $existing        = (object) ['stock' => 10]; // current merchant stock
        $warehouseProduct = (object) ['stock' => 30];

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(2, 5)
            ->andReturn($existing);

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->with(1, 5)
            ->andReturn($warehouseProduct);

        // diff = 20 - 10 = 10, warehouse 30 - 10 = 20
        $this->warehouseProductRepo->shouldReceive('updateStock')
            ->with(1, 5, 20)
            ->once();

        $this->merchantProductRepo->shouldReceive('updateStock')
            ->with(2, 5, 20)
            ->once()
            ->andReturn((object) ['stock' => 20]);

        $this->service->updateStock(2, 5, 20, 1);
    }

    /** @test */
    public function test_update_stock_decrease_returns_to_warehouse(): void
    {
        $existing        = (object) ['stock' => 20]; // current merchant stock
        $warehouseProduct = (object) ['stock' => 10];

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(2, 5)
            ->andReturn($existing);

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->with(1, 5)
            ->andReturn($warehouseProduct);

        // diff = 20 - 10 = 10, warehouse 10 + 10 = 20
        $this->warehouseProductRepo->shouldReceive('updateStock')
            ->with(1, 5, 20)
            ->once();

        $this->merchantProductRepo->shouldReceive('updateStock')
            ->with(2, 5, 10)
            ->once()
            ->andReturn((object) ['stock' => 10]);

        $this->service->updateStock(2, 5, 10, 1);
    }

    /** @test */
    public function test_update_stock_throws_if_product_not_assigned_to_merchant(): void
    {
        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->andReturn(null);

        $this->expectException(ValidationException::class);

        $this->service->updateStock(2, 5, 10, 1);
    }

    /** @test */
    public function test_update_stock_increase_throws_if_warehouse_stock_insufficient(): void
    {
        $existing         = (object) ['stock' => 10];
        $warehouseProduct = (object) ['stock' => 2]; // only 2, need 10 more

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->andReturn($existing);

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->andReturn($warehouseProduct);

        $this->expectException(ValidationException::class);

        $this->service->updateStock(2, 5, 20, 1); // wants 20, only 10+2=12 available
    }

    /** @test */
    public function test_remove_product_returns_stock_to_warehouse(): void
    {
        $merchantModel = Mockery::mock();
        $merchantModel->shouldReceive('products->detach')->with(5)->once()->andReturn(1);

        $existing = (object) [
            'stock'        => 15,
            'warehouse_id' => 1,
        ];
        $warehouseProduct = (object) ['stock' => 10];

        $this->merchantRepo->shouldReceive('getById')
            ->with(2, ['*'])
            ->andReturn($merchantModel);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(2, 5)
            ->andReturn($existing);

        $this->warehouseProductRepo->shouldReceive('getByWarehouseAndProduct')
            ->with(1, 5)
            ->andReturn($warehouseProduct);

        // Warehouse stock should be restored: 10 + 15 = 25
        $this->warehouseProductRepo->shouldReceive('updateStock')
            ->with(1, 5, 25)
            ->once();

        $this->service->removeProductFromMerchant(2, 5);
    }

    /** @test */
    public function test_remove_product_skips_stock_return_when_stock_is_zero(): void
    {
        $merchantModel = Mockery::mock();
        $merchantModel->shouldReceive('products->detach')->with(5)->once()->andReturn(1);

        $existing = (object) [
            'stock'        => 0,
            'warehouse_id' => 1,
        ];

        $this->merchantRepo->shouldReceive('getById')
            ->with(2, ['*'])
            ->andReturn($merchantModel);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(2, 5)
            ->andReturn($existing);

        // No warehouse stock update should happen
        $this->warehouseProductRepo->shouldNotReceive('updateStock');

        $this->service->removeProductFromMerchant(2, 5);
    }

    /** @test */
    public function test_remove_product_throws_if_merchant_not_found(): void
    {
        $this->merchantRepo->shouldReceive('getById')
            ->with(99, ['*'])
            ->andReturn(null);

        $this->expectException(ValidationException::class);

        $this->service->removeProductFromMerchant(99, 5);
    }

    /** @test */
    public function test_remove_product_throws_if_product_not_assigned(): void
    {
        $merchantModel = Mockery::mock();

        $this->merchantRepo->shouldReceive('getById')
            ->with(2, ['*'])
            ->andReturn($merchantModel);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(2, 5)
            ->andReturn(null);

        $this->expectException(ValidationException::class);

        $this->service->removeProductFromMerchant(2, 5);
    }
}
