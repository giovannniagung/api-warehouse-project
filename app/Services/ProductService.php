<?php

namespace App\Services;

use App\Repositories\ProductRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    private ProductRepository $productRepository;

    public function __construct(ProductRepository $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    /**
     * Mengambil semua data produk melalui repositori.
     */
    public function getAll(array $fields, int $perPage = 10)
    {
        return $this->productRepository->getAll($fields, $perPage);
    }

    /**
     * Mengambil data produk berdasarkan ID.
     */
    public function getById(int $id, array $fields)
    {
        return $this->productRepository->getById($id, $fields ?? ["*"]);
    }

    /**
     * Membuat produk baru dengan proses unggah thumbnail.
     */
    public function create(array $data)
    {
        if (
            isset($data["thumbnail"]) &&
            $data["thumbnail"] instanceof UploadedFile
        ) {
            $data["thumbnail"] = $this->uploadPhoto($data["thumbnail"]);
        }

        return $this->productRepository->create($data);
    }

    /**
     * Memperbarui data produk dan mengelola penggantian file thumbnail.
     */
    public function update(int $id, array $data)
    {
        $fields = ["*"];
        $product = $this->productRepository->getById($id, $fields);

        if (
            isset($data["thumbnail"]) &&
            $data["thumbnail"] instanceof UploadedFile
        ) {
            // Hapus thumbnail lama jika ada sebelum mengunggah yang baru
            if (!empty($product->thumbnail)) {
                $this->deletePhoto($product->thumbnail);
            }
            $data["thumbnail"] = $this->uploadPhoto($data["thumbnail"]);
        }

        return $this->productRepository->update($id, $data);
    }

    /**
     * Menghapus produk beserta file thumbnail-nya.
     */
    public function delete(int $id)
    {
        $fields = ["*"];
        $product = $this->productRepository->getById($id, $fields);

        if ($product->thumbnail) {
            $this->deletePhoto($product->thumbnail);
        }

        return $this->productRepository->delete($id);
    }

    /**
     * Fungsi internal untuk menyimpan foto ke direktori 'products'.
     */
    private function uploadPhoto(UploadedFile $photo)
    {
        return $photo->store("products", "public");
    }

    /**
     * Fungsi internal untuk menghapus file foto fisik dari disk public.
     */
    private function deletePhoto(string $photoPath)
    {
        $relativePath = "products/" . basename($photoPath);
        if (Storage::disk("public")->exists($relativePath)) {
            Storage::disk("public")->delete($relativePath);
        }
    }
}
