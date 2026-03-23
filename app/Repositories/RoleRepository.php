<?php

namespace App\Repositories;

use Spatie\Permission\Models\Role;

class RoleRepository
{
    /**
     * Mengambil semua data role dengan pagination.
     */
    public function getAll(array $fields)
    {
        return Role::select($fields)
            ->latest()
            ->paginate(50);
    }

    /**
     * Mengambil data role berdasarkan ID.
     */
    public function getById(int $id, array $fields)
    {
        return Role::select($fields)
            ->findOrFail($id);
    }

    /**
     * Membuat role baru dengan guard default 'web'.
     */
    public function create(array $data)
    {
        return Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);
    }

    /**
     * Memperbarui data role yang sudah ada.
     */
    public function update(int $id, array $data)
    {
        $role = Role::findOrFail($id);
        $role->update($data);
        
        return $role;
    }

    /**
     * Menghapus data role.
     */
    public function delete(int $id)
    {
        $role = Role::findOrFail($id);
        $role->delete();
    }
}