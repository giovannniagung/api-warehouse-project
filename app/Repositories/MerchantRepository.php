<?php

namespace App\Repositories;

use App\Models\Merchant;

class MerchantRepository
{
    /**
     * Mengambil semua data merchant dengan relasi keeper dan produk.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return Merchant::select($fields)
            ->with(['keeper', 'products.category'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Mengambil detail merchant berdasarkan ID.
     */
    public function getById(int $id, array $fields)
    {
        return Merchant::select($fields)
            ->with(['keeper', 'products.category'])
            ->findOrFail($id);
    }

    /**
     * Membuat data merchant baru.
     */
    public function create(array $data)
    {
        return Merchant::create($data);
    }

    /**
     * Memperbarui data merchant yang sudah ada.
     */
    public function update(int $id, array $data)
    {
        $merchant = Merchant::findOrFail($id);
        $merchant->update($data);
        return $merchant;
    }

    /**
     * Menghapus data merchant.
     */
    public function delete(int $id)
    {
        $merchant = Merchant::findOrFail($id);
        $merchant->delete();
    }

    /**
     * Mencari data merchant berdasarkan ID Keeper (User).
     */
    public function getByKeeperId(int $keeperId, array $fields)
    {
        return Merchant::select($fields)
            ->where('keeper_id', $keeperId)
            ->with(['keeper', 'products.category'])
            ->firstOrFail();
    }
}   