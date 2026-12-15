<?php

namespace App;

enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Mechanic = 'mechanic';
    case Apprentice = 'apprentice';

    /** Shared account the workshop tablet stays logged in with. */
    case Workshop = 'workshop';

    /**
     * Roles of people who repair bikes: they can be assigned to a ticket
     * and must be named when a status is changed.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Owner, self::Mechanic, self::Apprentice];
    }

    /**
     * On a shared account people have to say who they are; with a personal login we know.
     */
    public function isShared(): bool
    {
        return $this === self::Workshop;
    }

    public function canCreateTickets(): bool
    {
        return in_array($this, [self::Owner, self::Mechanic, self::Workshop], true);
    }

    /**
     * Creating and editing customers and bikes goes with creating tickets (drop-off at the counter).
     */
    public function canManageCustomers(): bool
    {
        return $this->canCreateTickets();
    }

    /**
     * Only the owner defines the sub-statuses inside the board columns.
     */
    public function canManageStatuses(): bool
    {
        return $this === self::Owner;
    }

    /**
     * Only the owner changes prices and services.
     */
    public function canManagePriceList(): bool
    {
        return $this === self::Owner;
    }

    /**
     * Anyone working on bikes can propose extra work; the owner's rules decide who checks it.
     */
    public function canProposeExtraWork(): bool
    {
        return $this->canChangeStatus();
    }

    /**
     * Checking extra work before the customer sees it, and setting the rules for that.
     */
    public function canReviewExtraWork(): bool
    {
        return $this === self::Owner;
    }

    /**
     * Lowering or dropping work the customer agreed to. More expensive always needs the customer.
     */
    public function canAdjustAgreedWork(): bool
    {
        return $this === self::Owner;
    }

    public function canChangeStatus(): bool
    {
        return in_array($this, [self::Owner, self::Mechanic, self::Apprentice, self::Workshop], true);
    }
}
