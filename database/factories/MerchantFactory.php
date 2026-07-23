<?php

namespace Database\Factories;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MerchantFactory extends Factory
{
    protected $model = Merchant::class;

    public function definition(): array
    {
        return [
            'name'      => fake()->unique()->company(),
            'address'   => fake()->address(),
            'photo'     => null,
            'phone'     => fake()->unique()->numerify('021#######'),
            'keeper_id' => User::factory(),
        ];
    }
}
