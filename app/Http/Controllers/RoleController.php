<?php

namespace App\Http\Controllers;

use App\Services\RoleService;
use App\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\RoleRequest;

class RoleController extends Controller
{
    private RoleService $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    public function index(): JsonResponse
    {
        $fields = ['id', 'name', 'guard_name'];
        $roles = $this->roleService->getAll($fields);
        return response()->json(RoleResource::collection($roles));
    }

    public function show(int $id): JsonResponse
    {
        $fields = ['id', 'name', 'guard_name'];
        $role = $this->roleService->getById($id, $fields);
        return response()->json(new RoleResource($role));
    }

    public function store(RoleRequest $request): JsonResponse
    {
        $role = $this->roleService->create($request->validated());
        return response()->json(new RoleResource($role), 201);
    }

    public function update(RoleRequest $request, int $id): JsonResponse
    {
        $role = $this->roleService->update($id, $request->validated());
        return response()->json(new RoleResource($role));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->roleService->delete($id);
        return response()->json([
            'message' => 'Role deleted successfully'
        ]);
    }
}
