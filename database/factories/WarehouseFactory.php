<?php

namespace Database\Factories;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    public function definition(): array
    {
        return [
            'name'    => fake()->unique()->company() . ' Warehouse',
            'address' => fake()->address(),
            'photo'   => null,
            'phone'   => fake()->unique()->numerify('021#######'),
        ];
    }
}
