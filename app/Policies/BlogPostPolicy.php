<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BlogPost;
use App\Models\User;

final class BlogPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('blog.manage');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('blog.manage');
    }

    public function update(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin() || $user->can('blog.manage');
    }

    public function delete(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin() || $user->can('blog.manage');
    }
}
