<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRoleRequest;
use App\Services\UserRoleService;

class UserRoleController extends Controller
{
    private UserRoleService $userRoleService;

    public function __construct(UserRoleService $userRoleService)
    {
        $this->userRoleService = $userRoleService;
    }

    public function assignRoleToUser(UserRoleRequest $request)
    {
        $userRole = $this->userRoleService->assignRoleToUser($request->user_id, $request->role_id);

        return response()->json([
            'message' => 'Role assigned to user successfully',
            'data' => $userRole,
        ], 200);
    }

    public function removeRoleFromUser(UserRoleRequest $request)
    {
        $userRole = $this->userRoleService->removeRoleFromUser($request->validated()['user_id'], $request->validated()['role_id']);

        return response()->json([
            'message' => 'Role removed from user successfully',
            'data' => $userRole,
        ], 200);
    }

    public function getUserRoles(int $userId)
    {
        try {
            $userRoles = $this->userRoleService->getUserRoles($userId);

            return response()->json([
                'message' => 'User roles retrieved successfully',
                'data' => $userRoles,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'User roles not found',
                'data' => null,
            ], 404);
        }
    }
}
