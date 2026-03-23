<?php

namespace App\Repositories;

use App\Models\WarehouseProduct;
use Illuminate\Validation\ValidationException;

class WarehouseProductRepository
{
    /**
     * Mencari rekod stok berdasarkan ID Gudang dan ID Produk.
     */
    public function getByWarehouseAndProduct(int $warehouseId, int $productId)
    {
        return WarehouseProduct::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->first();
    }

    /**
     * Memperbarui jumlah stok produk di gudang tertentu.
     * Melemparkan pengecualian jika produk tidak terdaftar di gudang tersebut.
     */
    public function updateStock(int $warehouseId, int $productId, int $stock)
    {
        $warehouseProduct = $this->getByWarehouseAndProduct($warehouseId, $productId);

        if (!$warehouseProduct) {
            throw ValidationException::withMessages([
                'product_id' => ['Product not found for this warehouse.']
            ]);
        }

        $warehouseProduct->update(['stock' => $stock]);

        return $warehouseProduct;
    }
}
