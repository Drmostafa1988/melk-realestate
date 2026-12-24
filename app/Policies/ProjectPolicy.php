<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

final class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('projects.manage');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('projects.manage');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isSuperAdmin() || $user->can('projects.manage');
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->isSuperAdmin() || $user->can('projects.manage');
    }
}
