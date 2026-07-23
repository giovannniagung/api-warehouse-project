<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryApiTest extends TestCase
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
    public function test_manager_can_list_categories(): void
    {
        Category::factory()->count(3)->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/categories');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_keeper_can_list_categories(): void
    {
        Category::factory()->count(2)->create();

        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson('/api/categories');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_unauthenticated_cannot_list_categories(): void
    {
        $response = $this->getJson('/api/categories');

        $response->assertStatus(401);
    }

    /** @test */
    public function test_manager_can_create_category(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/categories', [
                'name'    => 'Elektronik',
                'tagline' => 'Produk elektronik terbaik',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('categories', ['name' => 'Elektronik']);
    }

    /** @test */
    public function test_keeper_cannot_create_category(): void
    {
        $response = $this->actingAs($this->keeper, 'sanctum')
            ->postJson('/api/categories', [
                'name'    => 'Makanan',
                'tagline' => 'Makanan segar',
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_manager_can_update_category(): void
    {
        $category = Category::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($this->manager, 'sanctum')
            ->putJson("/api/categories/{$category->id}", [
                'name'    => 'New Name',
                'tagline' => 'Updated tagline',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('categories', ['name' => 'New Name']);
    }

    /** @test */
    public function test_manager_can_delete_category(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/categories/{$category->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    /** @test */
    public function test_create_category_validates_required_fields(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/categories', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
}
