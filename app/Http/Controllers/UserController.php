<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(): JsonResponse
    {
        $fields = ['id', 'name', 'email', 'photo', 'phone'];
        $users = $this->userService->getAll($fields ?: ['*']);
        return response()->json(UserResource::collection($users));
    }

    public function show(int $id): JsonResponse
    {
        $fields = ['id', 'name', 'email', 'photo', 'phone'];

        // Memanggil service untuk mendapatkan data dengan kolom spesifik
        $user = $this->userService->getById($id, $fields ?: ['*']);

        return response()->json(new UserResource($user));
    }

    /**
     * Menyimpan data pengguna baru (Registrasi/Tambah User).
     */
    public function store(UserRequest $request): JsonResponse
    {
        // Validasi data melalui UserRequest dan buat user melalui service
        $user = $this->userService->create($request->validated());

        return response()->json(new UserResource($user), 201);
    }

    /**
     * Memperbarui data pengguna yang sudah ada.
     */
    public function update(UserRequest $request, int $id): JsonResponse
    {
        // Memperbarui data melalui service dengan data yang sudah divalidasi
        $user = $this->userService->update($id, $request->validated());

        return response()->json(new UserResource($user));
    }

    /**
     * Menghapus data pengguna dari sistem.
     */
    public function destroy(int $id): JsonResponse
    {
        // Menghapus user melalui service
        $this->userService->delete($id);

        return response()->json([
            'message' => 'User deleted successfully'
        ]);
    }
}
