<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    /**
     * Everyone on the team can look customers up.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageCustomers();
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->role->canManageCustomers();
    }
}
