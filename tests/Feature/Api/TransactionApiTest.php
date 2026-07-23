<?php

namespace Tests\Feature\Api;

use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TransactionApiTest extends TestCase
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

    private function setupMerchantWithProduct(User $keeper, int $stock = 50, int $price = 10000): array
    {
        $merchant  = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $product   = Product::factory()->create(['price' => $price]);
        $warehouse = Warehouse::factory()->create();

        MerchantProduct::create([
            'merchant_id'  => $merchant->id,
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'stock'        => $stock,
        ]);

        return compact('merchant', 'product', 'warehouse');
    }

    /** @test */
    public function test_keeper_can_create_transaction_for_own_merchant(): void
    {
        ['merchant' => $merchant, 'product' => $product] = $this->setupMerchantWithProduct($this->keeper);

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/transactions', [
                'name'        => 'Andi Santoso',
                'phone'       => '081234567890',
                'merchant_id' => $merchant->id,
                'products'    => [
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['message' => 'Transaction created successfully']);

        $this->assertDatabaseHas('transactions', [
            'name'        => 'Andi Santoso',
            'merchant_id' => $merchant->id,
        ]);
    }

    /** @test */
    public function test_transaction_deducts_merchant_product_stock(): void
    {
        ['merchant' => $merchant, 'product' => $product] = $this->setupMerchantWithProduct($this->keeper, 50);

        $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/transactions', [
                'name'        => 'Customer',
                'phone'       => '081234567890',
                'merchant_id' => $merchant->id,
                'products'    => [
                    ['product_id' => $product->id, 'quantity' => 5],
                ],
            ]);

        // 50 - 5 = 45
        $this->assertDatabaseHas('merchant_products', [
            'merchant_id' => $merchant->id,
            'product_id'  => $product->id,
            'stock'       => 45,
        ]);
    }

    /** @test */
    public function test_transaction_calculates_correct_totals(): void
    {
        ['merchant' => $merchant, 'product' => $product] = $this->setupMerchantWithProduct($this->keeper, 100, 20000);

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/transactions', [
                'name'        => 'Budi',
                'phone'       => '081234567890',
                'merchant_id' => $merchant->id,
                'products'    => [
                    ['product_id' => $product->id, 'quantity' => 3], // 3 * 20000 = 60000
                ],
            ]);

        $response->assertStatus(201);

        // sub_total = 60000, tax = 6000, grand_total = 66000
        $this->assertDatabaseHas('transactions', [
            'sub_total'   => 60000,
            'tax_total'   => 6000,
            'grand_total' => 66000,
        ]);
    }

    /** @test */
    public function test_keeper_cannot_create_transaction_for_other_merchant(): void
    {
        // Create another keeper's merchant
        $otherKeeper = User::factory()->create();
        ['merchant' => $otherMerchant, 'product' => $product] = $this->setupMerchantWithProduct($otherKeeper, 50);

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/transactions', [
                'name'        => 'Unauthorized Customer',
                'phone'       => '081234567890',
                'merchant_id' => $otherMerchant->id,
                'products'    => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ]);

        // Should fail — keeper can only transact for their own merchant
        $response->assertStatus(422);
    }

    /** @test */
    public function test_transaction_fails_if_insufficient_stock(): void
    {
        ['merchant' => $merchant, 'product' => $product] = $this->setupMerchantWithProduct($this->keeper, 3);

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/transactions', [
                'name'        => 'Customer',
                'phone'       => '081234567890',
                'merchant_id' => $merchant->id,
                'products'    => [
                    ['product_id' => $product->id, 'quantity' => 10], // request 10, only 3
                ],
            ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function test_manager_can_list_all_transactions(): void
    {
        $keeper   = User::factory()->create();
        $merchant = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        Transaction::factory()->count(5)->create(['merchant_id' => $merchant->id]);

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/transactions');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_keeper_can_view_own_merchant_transactions(): void
    {
        $merchant = Merchant::factory()->create(['keeper_id' => $this->keeper->id]);
        Transaction::factory()->count(2)->create(['merchant_id' => $merchant->id]);

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson('/api/my-merchant/transactions');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_transaction_validates_required_fields(): void
    {
        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/transactions', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'merchant_id', 'products']);
    }

    /** @test */
    public function test_manager_can_view_transaction_detail(): void
    {
        $keeper      = User::factory()->create();
        $merchant    = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $transaction = Transaction::factory()->create(['merchant_id' => $merchant->id]);

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => $transaction->name]);
    }
}
