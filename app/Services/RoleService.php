<?php

namespace App\Services;

use App\Repositories\RoleRepository;

class RoleService
{
    private RoleRepository $roleRepository;

    /**
     * Injeksi RoleRepository melalui constructor.
     */
    public function __construct(RoleRepository $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    /**
     * Mengambil semua data role.
     */
    public function getAll(array $fields)
    {
        return $this->roleRepository->getAll($fields);
    }

    /**
     * Mengambil detail role berdasarkan ID.
     */
    public function getById(int $id, array $fields = null)
    {
        // Menggunakan default ['*'] jika $fields bernilai null
        return $this->roleRepository->getById($id, $fields ?? ['*']);
    }

    /**
     * Membuat role baru melalui repositori.
     */
    public function create(array $data)
    {
        return $this->roleRepository->create($data);
    }

    /**
     * Memperbarui data role yang sudah ada.
     */
    public function update(int $id, array $data)
    {
        return $this->roleRepository->update($id, $data);
    }

    /**
     * Menghapus data role.
     */
    public function delete(int $id)
    {
        return $this->roleRepository->delete($id);
    }
}