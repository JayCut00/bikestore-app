<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    /**
     * Everyone on the team can look up prices.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManagePriceList();
    }

    public function update(User $user, Service $service): bool
    {
        return $user->role->canManagePriceList();
    }
}
