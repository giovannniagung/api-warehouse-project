<?php

namespace App\Services;

use App\Repositories\UserRoleRepository;

class UserRoleService
{
    private UserRoleService $userRoleService;

    public function __construct(UserRoleService $userRoleService)
    {
        $this->userRoleService = $userRoleService;
    }

    public function assignRoleToUser(int $userId, int $roleId)
    {
        return $this->userRoleService->assignRoleToUser($userId, $roleId);
    }

    public function removeRoleFromUser(int $userId, int $roleId)
    {
        return $this->userRoleService->removeRoleFromUser($userId, $roleId);
    }

    public function getUserRoles(int $userId)
    {
        return $this->userRoleService->getUserRoles($userId);
    }
}