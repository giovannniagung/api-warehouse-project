<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductApiTest extends TestCase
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
    public function test_manager_can_list_products(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/products');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_keeper_can_list_products(): void
    {
        Product::factory()->count(2)->create();

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson('/api/products');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_manager_can_create_product(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/products', [
                'name'        => 'Laptop Baru',
                'about'       => 'Laptop gaming terbaru',
                'price'       => 15000000,
                'category_id' => $category->id,
                'is_popular'  => true,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('products', ['name' => 'Laptop Baru']);
    }

    /** @test */
    public function test_keeper_cannot_create_product(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/products', [
                'name'        => 'Produk Illegal',
                'about'       => 'Tidak seharusnya bisa dibuat',
                'price'       => 5000,
                'category_id' => $category->id,
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_create_product_validates_required_fields(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/products', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'price', 'category_id']);
    }

    /** @test */
    public function test_manager_can_show_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => $product->name]);
    }

    /** @test */
    public function test_manager_can_update_product(): void
    {
        $product  = Product::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->putJson("/api/products/{$product->id}", [
                'name'        => 'Updated Product',
                'about'       => 'Deskripsi baru',
                'price'       => 99000,
                'category_id' => $category->id,
                'is_popular'  => false,
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('products', ['name' => 'Updated Product']);
    }

    /** @test */
    public function test_manager_can_delete_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    /** @test */
    public function test_show_returns_404_for_nonexistent_product(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/products/99999');

        $response->assertStatus(404);
    }
}
