<?php

namespace App\Services;

use App\Repositories\CategoryRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CategoryService
{
    private $categoryRepository;

    public function __construct(CategoryRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    /**
     * Mengambil semua data kategori.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return $this->categoryRepository->getAll($fields, $perPage);
    }

    /**
     * Mengambil data kategori berdasarkan ID.
     */
    public function getById(int $id, array $fields = ['*'])
    {
        return $this->categoryRepository->getById($id, $fields);
    }

    /**
     * Membuat kategori baru dengan penanganan unggah foto.
     */
    public function create(array $data)
    {
        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $data['photo'] = $this->uploadPhoto($data['photo']);
        }

        return $this->categoryRepository->create($data);
    }

    /**
     * Memperbarui data kategori dan mengelola file foto lama.
     */
    public function update(int $id, array $data)
    {
        $fields = ['id', 'photo'];
        $category = $this->categoryRepository->getById($id, $fields);

        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            // Hapus foto lama jika ada sebelum mengunggah yang baru
            if (!empty($category->photo)) {
                $this->deletePhoto($category->photo);
            }
            $data['photo'] = $this->uploadPhoto($data['photo']);
        }

        return $this->categoryRepository->update($id, $data);
    }

    public function delete(int $id)
    {
        $fields = ['id', 'photo'];
        $category = $this->categoryRepository->getById($id, $fields);

        if ($category->photo) {
            $this->deletePhoto($category->photo);
        }

        return $this->categoryRepository->delete($id);
    }

    /**
     * Logika internal untuk mengunggah foto ke penyimpanan publik.
     */
    private function uploadPhoto(UploadedFile $photo)
    {
        return $photo->store('categories', 'public');
    }

    /**
     * Logika internal untuk menghapus file foto dari disk.
     */
    private function deletePhoto(?string $photoPath)
    {
        if (empty($photoPath)) {
            return;
        }
        $relativePath = 'categories/' . basename($photoPath);
        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
