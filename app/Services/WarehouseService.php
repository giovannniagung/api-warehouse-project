<?php

namespace App\Services;

use App\Repositories\WarehouseRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class WarehouseService
{
    private WarehouseRepository $warehouseRepository;

    public function __construct(WarehouseRepository $warehouseRepository)
    {
        $this->warehouseRepository = $warehouseRepository;
    }

    /**
     * Mengambil semua data gudang melalui repositori.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return $this->warehouseRepository->getAll($fields, $perPage);
    }

    /**
     * Mengambil data gudang berdasarkan ID.
     */
    public function getById(int $id, array $fields)
    {
        return $this->warehouseRepository->getById($id, $fields ?? ['*']);
    }

    /**
     * Membuat data gudang baru dengan proses unggah foto.
     */
    public function create(array $data)
    {
        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $data['photo'] = $this->uploadPhoto($data['photo']);
        }

        return $this->warehouseRepository->create($data);
    }

    /**
     * Memperbarui data gudang dan mengelola penggantian file foto.
     */
    public function update(int $id, array $data)
    {
        $fields = ['*'];
        $warehouse = $this->warehouseRepository->getById($id, $fields);

        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            // Hapus foto lama jika ada sebelum mengunggah yang baru
            if (!empty($warehouse->photo)) {
                $this->deletePhoto($warehouse->photo);
            }
            $data['photo'] = $this->uploadPhoto($data['photo']);
        }

        return $this->warehouseRepository->update($id, $data);
    }

    /**
     * Menambahkan produk ke gudang tanpa menghapus relasi produk yang sudah ada.
     */
    public function attachProduct(int $warehouseId, int $productId, int $stock)
    {
        $warehouse = $this->warehouseRepository->getById($warehouseId, ['id']);

        $warehouse->products()->syncWithoutDetaching([
            $productId => ['stock' => $stock],
        ]);
    }

    /**
     * Menghapus hubungan produk dari gudang tertentu.
     */
    public function detachProduct(int $warehouseId, int $productId)
    {
        $warehouse = $this->warehouseRepository->getById($warehouseId, ['id']);
        $warehouse->products()->detach($productId);
    }

    /**
     * Memperbarui jumlah stok produk pada tabel pivot gudang.
     */
    public function updateProductStock(int $warehouseId, int $productId, int $stock)
    {
        $warehouse = $this->warehouseRepository->getById($warehouseId, ['id']);

        $warehouse->products()->updateExistingPivot($productId, [
            'stock' => $stock,
        ]);

        return $warehouse->products()->where('product_id', $productId)->first();
    }

    public function delete(int $id)
    {
        $fields = ['*'];
        $warehouse = $this->warehouseRepository->getById($id, $fields);

        if ($warehouse->photo) {
            $this->deletePhoto($warehouse->photo);
        }

        return $this->warehouseRepository->delete($id);
    }

    /**
     * Fungsi internal untuk menyimpan foto ke direktori 'warehouses'.
     */
    private function uploadPhoto(UploadedFile $photo)
    {
        return $photo->store('warehouses', 'public');
    }

    /**
     * Fungsi internal untuk menghapus file foto fisik dari disk public.
     */
    private function deletePhoto(string $photoPath)
    {
        $relativePath = 'warehouses/' . basename($photoPath);
        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
