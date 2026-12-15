<?php

namespace App\Policies;

use App\Models\Bike;
use App\Models\User;

class BikePolicy
{
    /**
     * Everyone on the team can see a bike and its repair history.
     */
    public function view(User $user, Bike $bike): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageCustomers();
    }

    public function update(User $user, Bike $bike): bool
    {
        return $user->role->canManageCustomers();
    }
}
