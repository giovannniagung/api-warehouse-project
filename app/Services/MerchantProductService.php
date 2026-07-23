<?php

namespace App\Services;

use App\Repositories\MerchantProductRepository;
use App\Repositories\WarehouseProductRepository;
use App\Repositories\MerchantRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MerchantProductService
{
    private MerchantProductRepository $merchantProductRepository;
    private WarehouseProductRepository $warehouseProductRepository;
    private MerchantRepository $merchantRepository;

    public function __construct(
        MerchantProductRepository $merchantProductRepository,
        WarehouseProductRepository $warehouseProductRepository,
        MerchantRepository $merchantRepository
    ) {
        $this->merchantProductRepository = $merchantProductRepository;
        $this->warehouseProductRepository = $warehouseProductRepository;
        $this->merchantRepository = $merchantRepository;
    }

    /**
     * Menugaskan produk dari gudang ke merchant dengan validasi stok.
     */
    public function assignProductToMerchant(array $data)
    {
        return DB::transaction(function () use ($data) {

            // Mengambil data stok produk di gudang asal
            $warehouseProduct = $this->warehouseProductRepository->getByWarehouseAndProduct(
                $data['warehouse_id'],
                $data['product_id']
            );

            // Validasi: Cek keberadaan produk di gudang dan kecukupan stok
            if (!$warehouseProduct || $warehouseProduct->stock < $data['stock']) {
                throw ValidationException::withMessages([
                    'stock' => ['Insufficient stock in warehouse.']
                ]);
            }

            // Validasi: Cek apakah produk sudah terdaftar di merchant ini
            $existingProduct = $this->merchantProductRepository->getByMerchantAndProduct(
                $data['merchant_id'],
                $data['product_id']
            );

            if ($existingProduct) {
                throw ValidationException::withMessages([
                    'product' => ['Product already exists in this merchant.']
                ]);
            }

            // Kurangi stok di gudang
            $this->warehouseProductRepository->updateStock(
                $data['warehouse_id'],
                $data['product_id'],
                $warehouseProduct->stock - $data['stock']
            );

            // Tambahkan produk ke merchant (buat rekod baru di merchant_products)
            return $this->merchantProductRepository->create($data);
        });
    }

    public function updateStock(int $merchantId, int $productId, int $newStock, int$warehouseId)
    {
        return DB::transaction(function () use ($merchantId, $productId, $newStock, $warehouseId) {
            $existing = $this->merchantProductRepository->getByMerchantAndProduct($merchantId, $productId);

            if (!$existing){
                throw ValidationException::withMessages([
                    'product' => ['Product not assigned to this merchant.']
                ]);
            }

            if (is_null($warehouseId) || $warehouseId <= 0) {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['warehouse ID is required when increasing stock']
                ]);
            }

            $currentStock = $existing->stock;

            if ($newStock > $currentStock) {
                $diff = $newStock - $currentStock;

                $warehouseProduct = $this->warehouseProductRepository->getByWarehouseAndProduct($warehouseId, $productId);

                if(!$warehouseProduct || $warehouseProduct->stock < $diff) {
                    throw ValidationException::withMessages([
                        'stock' => ['Insufficient stock in warehouse.']
                    ]);
                }

                $this->warehouseProductRepository->updateStock($warehouseId, $productId, $warehouseProduct->stock - $diff);
            }

            if ($newStock < $currentStock) {
                $diff = $currentStock - $newStock;

                $warehouseProduct = $this->warehouseProductRepository->getByWarehouseAndProduct($warehouseId, $productId);

                if(!$warehouseProduct) {
                    throw ValidationException::withMessages([
                        'warehouse' => ['Product not found in warehouse']
                    ]);
                }

                $this->warehouseProductRepository->updateStock($warehouseId, $productId, $warehouseProduct->stock + $diff);
            }

            return $this->merchantProductRepository->updateStock($merchantId, $productId, $newStock);
        });
    }

    /**
     * Menghapus produk dari daftar milik merchant.
     * Sisa stok di merchant dikembalikan ke gudang asal secara atomik.
     */
    public function removeProductFromMerchant(int $merchantId, int $productId)
    {
        return DB::transaction(function () use ($merchantId, $productId) {
            // Mencari data merchant
            $merchant = $this->merchantRepository->getById($merchantId, ['*']);

            if (!$merchant) {
                throw ValidationException::withMessages([
                    'product' => ['merchant not found.']
                ]);
            }

            // Mengecek apakah produk memang terhubung dengan merchant tersebut
            $exists = $this->merchantProductRepository->getByMerchantAndProduct($merchantId, $productId);

            if (!$exists) {
                throw ValidationException::withMessages([
                    'product' => ['Product not assigned to this merchant.']
                ]);
            }

            // Kembalikan sisa stok ke gudang asal sebelum detach
            if ($exists->stock > 0 && $exists->warehouse_id) {
                $warehouseProduct = $this->warehouseProductRepository
                    ->getByWarehouseAndProduct($exists->warehouse_id, $productId);

                if ($warehouseProduct) {
                    $this->warehouseProductRepository->updateStock(
                        $exists->warehouse_id,
                        $productId,
                        $warehouseProduct->stock + $exists->stock
                    );
                }
            }

            // Melakukan detach produk dari merchant
            return $merchant->products()->detach($productId);
        });
    }
}
