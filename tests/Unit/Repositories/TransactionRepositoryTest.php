<?php

namespace Tests\Unit\Repositories;

use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionProduct;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\TransactionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\TestCase;

class TransactionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TransactionRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new TransactionRepository();
    }

    private function createTransaction(): Transaction
    {
        $keeper   = User::factory()->create();
        $merchant = Merchant::factory()->create(['keeper_id' => $keeper->id]);

        return Transaction::factory()->create(['merchant_id' => $merchant->id]);
    }

    /** @test */
    public function test_get_all_returns_paginated_results(): void
    {
        $this->createTransaction();
        $this->createTransaction();

        $result = $this->repo->getAll(['*']);

        $this->assertEquals(2, $result->total());
    }

    /** @test */
    public function test_get_all_eager_loads_relations(): void
    {
        $this->createTransaction();

        $result = $this->repo->getAll(['*']);

        $transaction = $result->first();
        $this->assertTrue($transaction->relationLoaded('merchant'));
    }

    /** @test */
    public function test_get_by_id_returns_transaction_with_relations(): void
    {
        $transaction = $this->createTransaction();

        $result = $this->repo->getById($transaction->id, ['*']);

        $this->assertEquals($transaction->id, $result->id);
        $this->assertTrue($result->relationLoaded('merchant'));
    }

    /** @test */
    public function test_get_by_id_throws_if_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->repo->getById(99999, ['*']);
    }

    /** @test */
    public function test_create_persists_transaction(): void
    {
        $keeper   = User::factory()->create();
        $merchant = Merchant::factory()->create(['keeper_id' => $keeper->id]);

        $result = $this->repo->create([
            'name'        => 'Budi Santoso',
            'phone'       => '081234567890',
            'sub_total'   => 50000,
            'tax_total'   => 5000,
            'grand_total' => 55000,
            'merchant_id' => $merchant->id,
        ]);

        $this->assertDatabaseHas('transactions', [
            'name'        => 'Budi Santoso',
            'grand_total' => 55000,
        ]);
        $this->assertEquals(55000, $result->grand_total);
    }

    /** @test */
    public function test_create_transaction_products_persists_items(): void
    {
        $transaction = $this->createTransaction();
        $product     = Product::factory()->create(['price' => 10000]);

        $this->repo->createTransactionProducts($transaction->id, [
            [
                'product_id' => $product->id,
                'quantity'   => 2,
                'price'      => 10000,
                'sub_total'  => 20000,
            ],
        ]);

        $this->assertDatabaseHas('transaction_products', [
            'transaction_id' => $transaction->id,
            'product_id'     => $product->id,
            'quantity'       => 2,
            'sub_total'      => 20000,
        ]);
    }

    /** @test */
    public function test_get_transactions_by_merchant_filters_correctly(): void
    {
        $keeper    = User::factory()->create();
        $merchant1 = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $merchant2 = Merchant::factory()->create();

        Transaction::factory()->count(3)->create(['merchant_id' => $merchant1->id]);
        Transaction::factory()->count(2)->create(['merchant_id' => $merchant2->id]);

        $result = $this->repo->getTransactionsByMerchant($merchant1->id);

        $this->assertEquals(3, $result->total());
    }
}
