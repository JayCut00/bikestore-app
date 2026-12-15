<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Everyone on the team can see the board and open a ticket.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canCreateTickets();
    }

    /**
     * Editing task, description, due date and mechanic goes with creating tickets.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->role->canCreateTickets();
    }

    /**
     * Writing down the agreed work at drop-off, once per ticket.
     */
    public function agreeWork(User $user, Ticket $ticket): bool
    {
        return $user->role->canCreateTickets();
    }

    public function adjustWork(User $user, Ticket $ticket): bool
    {
        return $user->role->canAdjustAgreedWork();
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $user->role->canChangeStatus();
    }

    /**
     * Restoring a previous status (undo) is allowed for whoever may change statuses.
     */
    public function restore(User $user, Ticket $ticket): bool
    {
        return $user->role->canChangeStatus();
    }

    /**
     * Anyone working on bikes (apprentice included) can write notes.
     */
    public function addNote(User $user, Ticket $ticket): bool
    {
        return $user->role->canChangeStatus();
    }
}
