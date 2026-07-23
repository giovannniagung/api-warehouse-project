<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name'        => fake()->unique()->words(3, true),
            'thumbnail'   => null,
            'about'       => fake()->paragraph(),
            'price'       => fake()->numberBetween(5000, 500000),
            'category_id' => Category::factory(),
            'is_popular'  => fake()->boolean(),
        ];
    }
}
