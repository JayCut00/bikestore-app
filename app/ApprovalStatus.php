<?php

namespace App;

enum ApprovalStatus: string
{
    /** Waiting for the owner, the customer does not see it yet. */
    case InReview = 'in_review';
    case Rejected = 'rejected';
    /** Waiting for the customer. */
    case Sent = 'sent';
    case Approved = 'approved';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    /**
     * Proposals that still need a decision; a ticket has at most one.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::InReview, self::Sent];
    }

    public function label(): string
    {
        return match ($this) {
            self::InReview => 'Wartet auf Prüfung durch Jonas',
            self::Rejected => 'Von Jonas abgelehnt',
            self::Sent => 'Wartet auf den Kunden',
            self::Approved => 'Vom Kunden freigegeben',
            self::Declined => 'Vom Kunden abgelehnt',
            self::Withdrawn => 'Zurückgezogen',
        };
    }
}
