<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SpaBugfixTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'keeper', 'guard_name' => 'web']);

        $this->manager = User::factory()->create();
        $this->manager->assignRole('manager');
    }

    public function test_cookie_logout_ends_the_session(): void
    {
        config(['sanctum.stateful' => ['localhost:5174']]);

        $this->actingAs($this->manager, 'web')
            ->withHeader('Referer', 'http://localhost:5174')
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertGuest('web');
    }

    public function test_manager_can_assign_a_role(): void
    {
        $user = User::factory()->create();
        $keeper = Role::findByName('keeper', 'web');

        $this->actingAs($this->manager)
            ->postJson('/api/users/roles', ['user_id' => $user->id, 'role_id' => $keeper->id])
            ->assertOk();

        $this->assertTrue($user->fresh()->hasRole('keeper'));
    }

    public function test_warehouse_detail_includes_address(): void
    {
        $warehouse = Warehouse::factory()->create(['address' => 'Jalan Gudang 1']);

        $this->actingAs($this->manager)
            ->getJson("/api/warehouses/{$warehouse->id}")
            ->assertOk()
            ->assertJsonFragment(['address' => 'Jalan Gudang 1']);
    }

    public function test_merchant_detail_includes_address_and_phone(): void
    {
        $merchant = Merchant::factory()->create([
            'keeper_id' => $this->manager->id,
            'address' => 'Jalan Toko 1',
            'phone' => '081200000002',
        ]);

        $this->actingAs($this->manager)
            ->getJson("/api/merchants/{$merchant->id}")
            ->assertOk()
            ->assertJsonFragment(['address' => 'Jalan Toko 1'])
            ->assertJsonFragment(['phone' => '081200000002']);
    }

    /** @return array{User, Merchant, Transaction} */
    private function keeperWithTransaction(): array
    {
        $keeper = User::factory()->create();
        $keeper->assignRole('keeper');
        $merchant = Merchant::factory()->create(['keeper_id' => $keeper->id]);
        $product = Product::factory()->create();

        $transaction = Transaction::create([
            'name' => 'Pembeli', 'phone' => '081200000040', 'merchant_id' => $merchant->id,
            'sub_total' => 2000, 'tax_total' => 200, 'grand_total' => 2200,
        ]);
        $transaction->transactionProducts()->create([
            'product_id' => $product->id, 'quantity' => 2, 'price' => 1000, 'sub_total' => 2000,
        ]);

        return [$keeper, $merchant, $transaction];
    }

    public function test_current_user_includes_assigned_merchant(): void
    {
        [$keeper, $merchant] = $this->keeperWithTransaction();

        $this->actingAs($keeper)->getJson('/api/user')
            ->assertOk()->assertJsonPath('merchant.id', $merchant->id);
    }

    public function test_my_merchant_includes_keeper(): void
    {
        [$keeper] = $this->keeperWithTransaction();

        $this->actingAs($keeper)->getJson('/api/my-merchant')
            ->assertOk()->assertJsonPath('keeper.name', $keeper->name);
    }

    public function test_transaction_endpoints_include_items_with_product_and_category(): void
    {
        [$keeper, , $transaction] = $this->keeperWithTransaction();
        $category = $transaction->transactionProducts()->first()->product->category->name;

        foreach ([
            [$this->manager, '/api/transactions', '0.'],
            [$keeper, "/api/transactions/{$transaction->id}", ''],
            [$keeper, '/api/my-merchant/transactions', 'data.0.'],
        ] as [$user, $url, $prefix]) {
            $this->actingAs($user)->getJson($url)
                ->assertOk()
                ->assertJsonPath($prefix.'transaction_products.0.quantity', 2)
                ->assertJsonPath($prefix.'transaction_products.0.product.category.name', $category);
        }
    }

    public function test_keeper_cannot_view_another_merchants_transaction(): void
    {
        [, , $transaction] = $this->keeperWithTransaction();
        $other = User::factory()->create();
        $other->assignRole('keeper');
        $url = "/api/transactions/{$transaction->id}";

        // Keeper tanpa merchant, lalu keeper dengan merchant lain.
        $this->actingAs($other)->getJson($url)->assertForbidden();
        Merchant::factory()->create(['keeper_id' => $other->id]);
        $this->actingAs($other->fresh())->getJson($url)->assertForbidden();

        $this->actingAs($this->manager)->getJson($url)->assertOk();
    }

    public function test_transaction_items_survive_deleted_product_and_category(): void
    {
        [$keeper, , $transaction] = $this->keeperWithTransaction();
        $product = $transaction->transactionProducts()->first()->product;
        $name = $product->name;
        $category = $product->category->name;
        $product->category->delete();
        $product->delete();
        $merchantName = $transaction->merchant->name;
        $transaction->merchant->delete();

        $this->actingAs($this->manager)->getJson('/api/transactions')
            ->assertOk()->assertJsonPath('0.merchant.name', $merchantName);

        $this->actingAs($keeper)->getJson("/api/transactions/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('transaction_products.0.product.name', $name)
            ->assertJsonPath('transaction_products.0.product.category.name', $category)
            ->assertJsonPath('products.0.name', $name);
    }

    public function test_dashboard_summary_counts_every_transaction_in_scope(): void
    {
        [$keeper, $merchant, $transaction] = $this->keeperWithTransaction();
        $productId = $transaction->transactionProducts()->first()->product_id;

        // Lebih banyak dari satu halaman (15 manager, 10 keeper).
        for ($i = 0; $i < 15; $i++) {
            $extra = $transaction->replicate();
            $extra->save();
            $extra->transactionProducts()->create([
                'product_id' => $productId, 'quantity' => 2, 'price' => 1000, 'sub_total' => 2000,
            ]);
        }
        // Transaksi yang dihapus tidak ikut dihitung.
        $deleted = $transaction->replicate();
        $deleted->save();
        $deleted->transactionProducts()->create([
            'product_id' => $productId, 'quantity' => 9, 'price' => 1000, 'sub_total' => 9000,
        ]);
        $deleted->delete();

        [$otherKeeper] = $this->keeperWithTransaction();
        $idle = User::factory()->create();
        $idle->assignRole('keeper');

        foreach ([
            [$this->manager, 17, 37400, 34],
            [$keeper, 16, 35200, 32],
            [$otherKeeper, 1, 2200, 2],
            [$idle, 0, 0, 0],
        ] as [$user, $count, $revenue, $sold]) {
            $this->actingAs($user->fresh())->getJson('/api/dashboard-summary')
                ->assertOk()
                ->assertExactJson([
                    'total_transactions' => $count,
                    'total_revenue' => $revenue,
                    'total_products_sold' => $sold,
                ]);
        }
    }
}
