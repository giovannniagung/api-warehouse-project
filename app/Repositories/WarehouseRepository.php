<?php

namespace App\Repositories;

use App\Models\Warehouse;

class WarehouseRepository
{
    /**
     * Mengambil semua data gudang beserta produknya.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return Warehouse::select($fields)
            ->with(['products.category'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Mengambil detail gudang berdasarkan ID beserta produk dan kategori produknya.
     */
    public function getById(int $id, array $fields)
    {
        return Warehouse::select($fields)
            ->with(['products.category'])
            ->findOrFail($id);
    }

    /**
     * Membuat data gudang baru.
     */
    public function create(array $data)
    {
        return Warehouse::create($data);
    }

    /**
     * Memperbarui data gudang yang sudah ada.
     */
    public function update(int $id, array $data)
    {
        $warehouse = Warehouse::findOrFail($id);
        $warehouse->update($data);
        return $warehouse;
    }

    /**
     * Menghapus data gudang.
     */
    public function delete(int $id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $warehouse->delete();
    }
}
