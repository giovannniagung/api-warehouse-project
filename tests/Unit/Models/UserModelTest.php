<?php

namespace Tests\Unit\Models;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_has_many_merchants_via_keeper_id(): void
    {
        $user = User::factory()->create();

        Merchant::factory()->count(3)->create(['keeper_id' => $user->id]);

        $merchants = $user->merchants;

        $this->assertCount(3, $merchants);
        $this->assertInstanceOf(Merchant::class, $merchants->first());
    }

    /** @test */
    public function test_has_one_merchant_via_keeper_id(): void
    {
        $user     = User::factory()->create();
        $merchant = Merchant::factory()->create(['keeper_id' => $user->id]);

        $result = $user->merchant;

        $this->assertInstanceOf(Merchant::class, $result);
        $this->assertEquals($merchant->id, $result->id);
    }

    /** @test */
    public function test_has_one_merchant_returns_null_when_no_merchant(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->merchant);
    }

    /** @test */
    public function test_photo_accessor_returns_null_when_empty(): void
    {
        $user = User::factory()->create(['photo' => null]);

        $this->assertNull($user->photo);
    }

    /** @test */
    public function test_password_is_hidden_from_serialization(): void
    {
        $user = User::factory()->create();

        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    /** @test */
    public function test_user_can_have_roles(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\UserRoleSeeder']);

        $user = User::factory()->create();
        $user->assignRole('manager');

        $this->assertTrue($user->hasRole('manager'));
        $this->assertFalse($user->hasRole('keeper'));
    }
}
