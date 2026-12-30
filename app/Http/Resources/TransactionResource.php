<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'phone'       => $this->phone,
            'sub_total'   => $this->sub_total,
            'tax_total'   => $this->tax_total,
            'grand_total' => $this->grand_total,
            'merchant'    => $this->whenLoaded('merchant', fn () => [
                'id'   => $this->merchant->id,
                'name' => $this->merchant->name,
            ]),
            'products' => $this->whenLoaded('transactionProducts', function () {
                return $this->transactionProducts->map(fn ($tp) => [
                    'product_id' => $tp->product_id,
                    'name'       => optional($tp->product)->name,
                    'quantity'   => $tp->quantity,
                    'price'      => $tp->price,
                    'sub_total'  => $tp->sub_total,
                ]);
            }),
            // Bentuk yang dibaca SPA: baris transaksi beserta produk dan kategorinya.
            'transaction_products' => $this->whenLoaded('transactionProducts'),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
