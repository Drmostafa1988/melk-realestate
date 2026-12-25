<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Enforces dynamic anti-escalation hierarchy & primary Super Admin immunity across system and custom roles.
 */
final class RoleHierarchyGuard
{
    /** Fallback levels if hierarchy_level column has not migrated yet. @var array<string, int> */
    public const ROLE_LEVELS = [
        'super_admin' => 100,
        'sales_manager' => 70,
        'content_editor' => 50,
        'sales_agent' => 30,
    ];

    /** @var array<string, int>|null */
    private ?array $cachedLevels = null;

    public function forgetCache(): void
    {
        $this->cachedLevels = null;
    }

    /** @return array<string, int> */
    public function allRoleLevels(): array
    {
        if ($this->cachedLevels !== null) {
            return $this->cachedLevels;
        }

        $levels = [];

        try {
            if (Schema::hasTable('roles')) {
                $hasLevelCol = Schema::hasColumn('roles', 'hierarchy_level');
                $roles = Role::query()
                    ->where('guard_name', 'web')
                    ->when($hasLevelCol, static fn ($q) => $q->orderByDesc('hierarchy_level'))
                    ->orderBy('id')
                    ->get();

                foreach ($roles as $role) {
                    $default = self::ROLE_LEVELS[$role->name] ?? 40;
                    $level = $hasLevelCol && $role->hierarchy_level !== null
                        ? (int) $role->hierarchy_level
                        : $default;
                    $levels[$role->name] = $role->name === 'super_admin' ? 100 : min(95, max(1, $level));
                }
            }
        } catch (\Throwable) {
            // Safe fallback before migrations
        }

        if ($levels === []) {
            $levels = self::ROLE_LEVELS;
        }

        return $this->cachedLevels = $levels;
    }

    public function levelOf(?User $user): int
    {
        if ($user === null) {
            return 0;
        }

        if ($user->isSuperAdmin()) {
            return 100;
        }

        $levels = $this->allRoleLevels();
        $max = 0;
        foreach ($user->getRoleNames() as $roleName) {
            $max = max($max, $levels[$roleName] ?? (self::ROLE_LEVELS[$roleName] ?? 10));
        }

        return $max;
    }

    public function levelOfRole(string $roleName): int
    {
        if ($roleName === 'super_admin') {
            return 100;
        }

        $levels = $this->allRoleLevels();

        return $levels[$roleName] ?? (self::ROLE_LEVELS[$roleName] ?? 40);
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
            return ! $target->is_super_admin; // Primary seeded super_admin flag cannot be modified/deleted via team table
        }

        return $this->levelOf($actor) > $this->levelOf($target);
    }

    public function canAssignRole(User $actor, string $roleName): bool
    {
        if ($actor->isSuperAdmin()) {
            return array_key_exists($roleName, $this->allRoleLevels());
        }

        if ($roleName === 'super_admin') {
            return false;
        }

        return array_key_exists($roleName, $this->allRoleLevels())
            && $this->levelOf($actor) > $this->levelOfRole($roleName);
    }

    public function canManageRole(User $actor, Role $role): bool
    {
        // super_admin role is immutable to guarantee zero accidental self-lockout
        if ($role->name === 'super_admin') {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $this->levelOf($actor) > $this->levelOfRole($role->name);
    }

    /** @return array<int, string> */
    public function assignableRolesFor(User $actor): array
    {
        return array_values(array_filter(
            array_keys($this->allRoleLevels()),
            fn (string $role): bool => $this->canAssignRole($actor, $role)
        ));
    }

    /**
     * Permissions that the actor is allowed to grant to a role or user (strict anti-escalation).
     *
     * @return array<int, string>
     */
    public function grantablePermissionsFor(User $actor): array
    {
        $all = RbacCatalog::allPermissionNames();
        if ($actor->isSuperAdmin()) {
            return $all;
        }

        return array_values(array_filter(
            $all,
            static fn (string $perm): bool => $actor->can($perm)
        ));
    }
}
