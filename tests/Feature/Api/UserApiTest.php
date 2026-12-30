<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserApiTest extends TestCase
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
    public function test_manager_can_list_users(): void
    {
        User::factory()->count(3)->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(200);
    }

    /** @test */
    public function test_keeper_cannot_list_users(): void
    {
        $response = $this->actingAs($this->keeper, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthenticated_cannot_list_users(): void
    {
        $response = $this->getJson('/api/users');

        $response->assertStatus(401);
    }

    /** @test */
    public function test_manager_can_create_user(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/users', [
                'name'                  => 'New Keeper',
                'email'                 => 'newkeeper@example.com',
                'phone'                 => '081299998888',
                'password'              => 'password123',
                'password_confirmation' => 'password123',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'newkeeper@example.com']);
    }

    /** @test */
    public function test_manager_can_show_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->getJson("/api/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['email' => $user->email]);
    }

    /** @test */
    public function test_manager_can_assign_role_to_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/users/roles', [
                'user_id' => $user->id,
                'role_id' => Role::findByName('keeper', 'web')->id,
            ]);

        $response->assertStatus(200);
        $this->assertTrue($user->fresh()->hasRole('keeper'));
    }

    /** @test */
    public function test_create_user_validates_required_fields(): void
    {
        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/users', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    /** @test */
    public function test_manager_can_delete_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
