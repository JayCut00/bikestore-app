<?php

namespace App\Policies;

use App\Models\CustomStatus;
use App\Models\User;

class CustomStatusPolicy
{
    /**
     * Everyone sees the sub-statuses (they appear in the status picker).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageStatuses();
    }

    public function update(User $user, CustomStatus $customStatus): bool
    {
        return $user->role->canManageStatuses();
    }

    /**
     * A sub-status still used by a ticket can only be deactivated, not deleted.
     */
    public function delete(User $user, CustomStatus $customStatus): bool
    {
        return $user->role->canManageStatuses() && ! $customStatus->tickets()->exists();
    }
}
