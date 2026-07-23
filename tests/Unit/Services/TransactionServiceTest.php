<?php

namespace Tests\Unit\Services;

use App\Repositories\MerchantProductRepository;
use App\Repositories\MerchantRepository;
use App\Repositories\ProductRepository;
use App\Repositories\TransactionRepository;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    private TransactionService $service;
    private MockInterface $transactionRepo;
    private MockInterface $productRepo;
    private MockInterface $merchantRepo;
    private MockInterface $merchantProductRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transactionRepo     = Mockery::mock(TransactionRepository::class);
        $this->productRepo         = Mockery::mock(ProductRepository::class);
        $this->merchantRepo        = Mockery::mock(MerchantRepository::class);
        $this->merchantProductRepo = Mockery::mock(MerchantProductRepository::class);

        $this->service = new TransactionService(
            $this->transactionRepo,
            $this->productRepo,
            $this->merchantRepo,
            $this->merchantProductRepo
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function test_create_transaction_calculates_correct_totals(): void
    {
        // Arrange
        $userId = 1;
        Auth::shouldReceive('id')->andReturn($userId);

        $merchant        = (object) ['id' => 10, 'keeper_id' => $userId];
        $product         = (object) ['id' => 1, 'name' => 'Product A', 'price' => 10000];
        $merchantProduct = (object) ['stock' => 50];

        // Use a Mockery mock for Transaction so ->fresh() works
        $transaction = Mockery::mock(\App\Models\Transaction::class)->makePartial();
        $transaction->id = 99;
        $transaction->shouldReceive('fresh')->andReturn($transaction);

        $this->merchantRepo->shouldReceive('getById')
            ->with(10, ['id', 'keeper_id'])
            ->andReturn($merchant);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(10, 1)
            ->andReturn($merchantProduct);

        $this->productRepo->shouldReceive('getById')
            ->with(1, ['id', 'name', 'price'])
            ->andReturn($product);

        $this->merchantProductRepo->shouldReceive('updateStock')
            ->with(10, 1, 47) // 50 - 3 = 47
            ->once();

        // sub_total = 3 * 10000 = 30000
        // tax_total = 30000 * 0.1 = 3000
        // grand_total = 33000
        $this->transactionRepo->shouldReceive('create')
            ->with(Mockery::on(function ($data) {
                return $data['sub_total'] === 30000
                    && $data['tax_total'] === 3000.0
                    && $data['grand_total'] === 33000.0;
            }))
            ->andReturn($transaction);

        $this->transactionRepo->shouldReceive('createTransactionProducts')
            ->with(99, Mockery::any())
            ->once();

        // Act
        $result = $this->service->createTransaction([
            'name'        => 'John Doe',
            'phone'       => '081234567890',
            'merchant_id' => 10,
            'products'    => [
                ['product_id' => 1, 'quantity' => 3],
            ],
        ]);

        $this->assertNotNull($result);
    }

    /** @test */
    public function test_create_transaction_throws_if_merchant_not_found(): void
    {
        Auth::shouldReceive('id')->andReturn(1);

        $this->merchantRepo->shouldReceive('getById')
            ->with(99, ['id', 'keeper_id'])
            ->andReturn(null);

        $this->expectException(ValidationException::class);

        $this->service->createTransaction([
            'name'        => 'John',
            'phone'       => '081234567890',
            'merchant_id' => 99,
            'products'    => [['product_id' => 1, 'quantity' => 1]],
        ]);
    }

    /** @test */
    public function test_create_transaction_throws_if_keeper_unauthorized(): void
    {
        // Auth user ID = 1, but merchant belongs to keeper_id = 2
        Auth::shouldReceive('id')->andReturn(1);

        $merchant = (object) ['id' => 10, 'keeper_id' => 2];

        $this->merchantRepo->shouldReceive('getById')
            ->with(10, ['id', 'keeper_id'])
            ->andReturn($merchant);

        $this->expectException(ValidationException::class);

        $this->service->createTransaction([
            'name'        => 'John',
            'phone'       => '081234567890',
            'merchant_id' => 10,
            'products'    => [['product_id' => 1, 'quantity' => 1]],
        ]);
    }

    /** @test */
    public function test_create_transaction_throws_if_insufficient_stock(): void
    {
        Auth::shouldReceive('id')->andReturn(1);

        $merchant = (object) ['id' => 10, 'keeper_id' => 1];
        // Only 2 in stock, but request needs 5
        $merchantProduct = (object) ['stock' => 2];

        $this->merchantRepo->shouldReceive('getById')
            ->with(10, ['id', 'keeper_id'])
            ->andReturn($merchant);

        $this->merchantProductRepo->shouldReceive('getByMerchantAndProduct')
            ->with(10, 1)
            ->andReturn($merchantProduct);

        $this->expectException(ValidationException::class);

        $this->service->createTransaction([
            'name'        => 'John',
            'phone'       => '081234567890',
            'merchant_id' => 10,
            'products'    => [['product_id' => 1, 'quantity' => 5]],
        ]);
    }

    /** @test */
    public function test_get_all_delegates_to_repository(): void
    {
        $this->transactionRepo->shouldReceive('getAll')
            ->with(['*'])
            ->once()
            ->andReturn(collect([]));

        $result = $this->service->getAll(['*']);

        $this->assertNotNull($result);
    }

    /** @test */
    public function test_get_transaction_by_id_throws_if_not_found(): void
    {
        $this->transactionRepo->shouldReceive('getById')
            ->with(999, ['*'])
            ->andReturn(null);

        $this->expectException(ValidationException::class);

        $this->service->getTransactionById(999, ['*']);
    }
}
