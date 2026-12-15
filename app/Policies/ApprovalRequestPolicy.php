<?php

namespace App\Policies;

use App\Models\ApprovalRequest;
use App\Models\User;

class ApprovalRequestPolicy
{
    public function create(User $user): bool
    {
        return $user->role->canProposeExtraWork();
    }

    /**
     * The owner's list of proposals to check, and the decision itself.
     */
    public function review(User $user): bool
    {
        return $user->role->canReviewExtraWork();
    }

    public function withdraw(User $user, ApprovalRequest $approvalRequest): bool
    {
        return $user->role->canProposeExtraWork();
    }
}
