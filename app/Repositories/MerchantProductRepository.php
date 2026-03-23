<?php

namespace App\Repositories;

use App\Models\MerchantProduct;
use Illuminate\Validation\ValidationException;

class MerchantProductRepository
{
    /**
     * Membuat rekod baru untuk produk merchant.
     */
    public function create(array $data)
    {
        return MerchantProduct::create($data);
    }

    /**
     * Mengambil data stok berdasarkan ID Merchant dan ID Produk.
     */
    public function getByMerchantAndProduct(int $merchantId, int $productId)
    {
        return MerchantProduct::where('merchant_id', $merchantId)
            ->where('product_id', $productId)
            ->first();
    }

    /**
     * Memperbarui jumlah stok produk milik merchant tertentu.
     * Melemparkan error jika produk tersebut tidak terdaftar pada merchant.
     */
    public function updateStock(int $merchantId, int $productId, int $stock)
    {
        $merchantProduct = $this->getByMerchantAndProduct($merchantId, $productId);

        if (!$merchantProduct) {
            throw ValidationException::withMessages([
                'product_id' => ['Product not found for this merchant.']
            ]);
        }

        $merchantProduct->update(['stock' => $stock]);

        return $merchantProduct;
    }
}