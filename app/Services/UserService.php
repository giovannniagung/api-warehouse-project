<?php

namespace App\Services;

use App\Repositories\UserRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UserService
{
    private UserRepository $userRepository;

    /**
     * Injeksi UserRepository melalui constructor.
     */
    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Mengambil semua data pengguna.
     */
    public function getAll(array $fields)
    {
        return $this->userRepository->getAll($fields);
    }

    /**
     * Mengambil detail pengguna berdasarkan ID.
     */
    public function getById(int $id, array $fields = null)
    {
        return $this->userRepository->getById($id, $fields ?? ["*"]);
    }

    /**
     * Membuat pengguna baru dengan enkripsi password dan unggah foto.
     */
    public function create(array $data)
    {
        // Enkripsi password menggunakan bcrypt
        if (isset($data["password"])) {
            $data["password"] = bcrypt($data["password"]);
        }

        // Penanganan unggah foto jika ada
        if (isset($data["photo"]) && $data["photo"] instanceof UploadedFile) {
            $data["photo"] = $this->uploadPhoto($data["photo"]);
        }

        return $this->userRepository->create($data);
    }

    /**
     * Memperbarui data pengguna dan mengelola pergantian foto lama.
     */
    public function update(int $id, array $data)
    {
        $user = $this->userRepository->getById($id, ["id", "photo"]);

        if (isset($data["password"])) {
            $data["password"] = bcrypt($data["password"]);
        }

        if (isset($data["photo"]) && $data["photo"] instanceof UploadedFile) {
            // Hapus foto lama sebelum menyimpan yang baru
            if (!empty($user->photo)) {
                $this->deletePhoto($user->photo);
            }
            $data["photo"] = $this->uploadPhoto($data["photo"]);
        }

        return $this->userRepository->update($id, $data);
    }

    /**
     * Menghapus pengguna beserta file foto fisiknya.
     */
    public function delete(int $id)
    {
        $user = $this->userRepository->getById($id, ["id", "photo"]);

        if (!empty($user->photo)) {
            $this->deletePhoto($user->photo);
        }

        return $this->userRepository->delete($id);
    }

    /**
     * Fungsi internal untuk menyimpan foto ke folder 'users'.
     */
    private function uploadPhoto(UploadedFile $photo): string
    {
        return $photo->store("users", "public");
    }

    /**
     * Fungsi internal untuk menghapus foto dari penyimpanan publik.
     */
    private function deletePhoto(string $photoPath): void
    {
        $relativePath = "users/" . basename($photoPath);
        if (Storage::disk("public")->exists($relativePath)) {
            Storage::disk("public")->delete($relativePath);
        }
    }
}
