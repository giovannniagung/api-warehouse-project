<?php

namespace Database\Factories;

use App\Models\Merchant;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        $subTotal  = fake()->numberBetween(10000, 1000000);
        $taxTotal  = (int) ($subTotal * 0.1);
        $grandTotal = $subTotal + $taxTotal;

        return [
            'name'        => fake()->name(),
            'phone'       => fake()->numerify('08##########'),
            'sub_total'   => $subTotal,
            'tax_total'   => $taxTotal,
            'grand_total' => $grandTotal,
            'merchant_id' => Merchant::factory(),
        ];
    }
}
