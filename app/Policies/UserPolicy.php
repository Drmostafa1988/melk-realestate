<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RoleHierarchyGuard;

final class UserPolicy
{
    public function __construct(
        private readonly RoleHierarchyGuard $hierarchy
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('users.manage');
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->isSuperAdmin() && ! $actor->can('users.manage')) {
            return false;
        }

        return $this->hierarchy->canManageUser($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        if (! $actor->isSuperAdmin() && ! $actor->can('users.manage')) {
            return false;
        }

        return $this->hierarchy->canManageUser($actor, $target);
    }
}
