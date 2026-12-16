<?php

namespace App\Notifications;

/**
 * Gives the customer the personal link straight away. The bike may still have to be brought in.
 */
class TicketCreated extends TicketNotification
{
    public function smsText(): string
    {
        return "Kettenblatt: Ihr Auftrag {$this->ticket->number} ist angelegt. Status und Details: {$this->ticket->customerUrl()}";
    }

    public function kind(): string
    {
        return 'angelegt';
    }

    protected function isStillRelevant(): bool
    {
        return ! $this->ticket->status->isFinal();
    }
}
