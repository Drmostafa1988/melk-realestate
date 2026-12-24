<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

final class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leads.view') || $user->can('leads.view_own');
    }

    public function view(User $user, Lead $lead): bool
    {
        if ($user->isSuperAdmin() || $user->can('leads.view')) {
            return true;
        }

        return $user->can('leads.view_own') && $lead->assigned_to === $user->id;
    }

    public function update(User $user, Lead $lead): bool
    {
        if ($user->isSuperAdmin() || $user->can('leads.manage')) {
            return true;
        }

        return $user->can('leads.view_own') && $lead->assigned_to === $user->id;
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->isSuperAdmin() || $user->can('leads.delete');
    }

    public function export(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('leads.export');
    }
}
