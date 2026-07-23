<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionProductFactory extends Factory
{
    protected $model = TransactionProduct::class;

    public function definition(): array
    {
        $price    = fake()->numberBetween(5000, 500000);
        $quantity = fake()->numberBetween(1, 10);

        return [
            'transaction_id' => Transaction::factory(),
            'product_id'     => Product::factory(),
            'quantity'       => $quantity,
            'price'          => $price,
            'sub_total'      => $price * $quantity,
        ];
    }
}
