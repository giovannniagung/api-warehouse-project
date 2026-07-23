<?php

namespace App\Services;

use App\Repositories\MerchantRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MerchantService
{
    private MerchantRepository $merchantRepository;

    public function __construct(MerchantRepository $merchantRepository)
    {
        $this->merchantRepository = $merchantRepository;
    }

    /**
     * Mengambil semua data merchant melalui repositori.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return $this->merchantRepository->getAll($fields, $perPage);
    }

    /**
     * Mengambil data merchant berdasarkan ID.
     */
    public function getById(int $id, array $fields = null)
    {
        return $this->merchantRepository->getById($id, $fields ?? ['id', 'name']);
    }

    /**
     * Membuat merchant baru dan menangani unggahan foto.
     */
    public function create(array $data)
    {
        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $data['photo'] = $this->uploadPhoto($data['photo']);
        }

        return $this->merchantRepository->create($data);
    }

    /**
     * Memperbarui data merchant dan mengganti foto lama jika ada unggahan baru.
     */
    public function update(int $id, array $data)
    {
        $fields = ['*'];
        $merchant = $this->merchantRepository->getById($id, $fields);

        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            // Hapus foto lama sebelum mengunggah yang baru
            if (!empty($merchant->photo)) {
                $this->deletePhoto($merchant->photo);
            }
            $data['photo'] = $this->uploadPhoto($data['photo']);
        }

        return $this->merchantRepository->update($id, $data);
    }

    /**
     * Menghapus merchant beserta file fotonya dari penyimpanan.
     */
    public function delete(int $id)
    {
        $fields = ['*'];
        $merchant = $this->merchantRepository->getById($id, $fields);

        if ($merchant->photo) {
            $this->deletePhoto($merchant->photo);
        }

        return $this->merchantRepository->delete($id);
    }

    /**
     * Mencari merchant berdasarkan ID penjaga (keeper_id).
     */
    public function getByKeeperId(int $keeperId)
    {
        $fields = ['*'];
        return $this->merchantRepository->getByKeeperId($keeperId, $fields);
    }

    /**
     * Fungsi internal untuk menyimpan foto ke direktori 'merchants'.
     */
    private function uploadPhoto(UploadedFile $photo): string
    {
        return $photo->store('merchants', 'public');
    }

    /**
     * Fungsi internal untuk menghapus file foto fisik dari disk public.
     */
    private function deletePhoto(string $photoPath): void
    {
        $relativePath = 'merchants/' . basename($photoPath);
        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}