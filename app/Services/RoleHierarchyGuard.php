<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/**
 * Enforces anti-escalation hierarchy & primary Super Admin immunity.
 */
final class RoleHierarchyGuard
{
    /** @var array<string, int> */
    public const ROLE_LEVELS = [
        'super_admin' => 100,
        'sales_manager' => 70,
        'content_editor' => 50,
        'sales_agent' => 30,
    ];

    public function levelOf(?User $user): int
    {
        if ($user === null) {
            return 0;
        }

        if ($user->isSuperAdmin()) {
            return 100;
        }

        $max = 0;
        foreach ($user->getRoleNames() as $roleName) {
            $max = max($max, self::ROLE_LEVELS[$roleName] ?? 10);
        }

        return $max;
    }

    public function levelOfRole(string $roleName): int
    {
        return self::ROLE_LEVELS[$roleName] ?? 10;
    }

    public function canManageUser(User $actor, User $target): bool
    {
        // Primary super_admin accounts are immune to tampering by non-super-admins or self-destruction
        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        if ($actor->id === $target->id) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return ! $target->is_super_admin; // Primary seeded super_admin flag cannot be modified via UI
        }

        return $this->levelOf($actor) > $this->levelOf($target);
    }

    public function canAssignRole(User $actor, string $roleName): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $this->levelOf($actor) > $this->levelOfRole($roleName);
    }

    /** @return array<int, string> */
    public function assignableRolesFor(User $actor): array
    {
        return array_values(array_filter(
            array_keys(self::ROLE_LEVELS),
            fn (string $role): bool => $this->canAssignRole($actor, $role)
        ));
    }
}
