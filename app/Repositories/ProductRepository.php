<?php

namespace App\Repositories;

use App\Models\Product;

class ProductRepository
{
    /**
     * Mengambil semua data produk beserta relasi kategorinya.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return Product::select($fields)
            ->with(['category'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Mengambil detail produk berdasarkan ID beserta relasi kategorinya.
     */
    public function getById(int $id, array $fields)
    {
        return Product::select($fields)
            ->with(['category'])
            ->findOrFail($id);
    }

    /**
     * Membuat data produk baru.
     */
    public function create(array $data)
    {
        return Product::create($data);
    }

    /**
     * Memperbarui data produk yang sudah ada.
     */
    public function update(int $id, array $data)
    {
        $product = Product::findOrFail($id);
        $product->update($data);
        return $product;
    }

    /**
     * Menghapus data produk (Soft Delete jika diaktifkan di model).
     */
    public function delete(int $id)
    {
        $product = Product::findOrFail($id);
        $product->delete();
    }
}
