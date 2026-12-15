<?php

namespace App\Notifications;

use App\Models\Customer;
use App\Models\Ticket;
use App\TicketStatus;
use Illuminate\Notifications\Messages\MailMessage;

class BikeReady extends TicketNotification
{
    /** Longer than the board offers "Rückgängig" (10 seconds). */
    public const DELAY_SECONDS = 15;

    /**
     * @param  int  $statusChangeId  The step to "Fertig"; after an undo or correction it is no longer the last one.
     */
    public function __construct(Ticket $ticket, public int $statusChangeId)
    {
        parent::__construct($ticket);
        $this->delay(self::DELAY_SECONDS);
    }

    public function smsText(): string
    {
        return "Kettenblatt: Ihr Fahrrad ist fertig und abholbereit. Abholzeiten: {$this->ticket->customerUrl()}";
    }

    public function toMail(Customer $customer): MailMessage
    {
        return $this->mailMessage(
            $customer,
            'Ihr Fahrrad ist fertig',
            ['Ihr Fahrrad ist fertig und kann abgeholt werden. Wir freuen uns auf Sie.'],
            [
                ...array_map(fn (string $hours): array => ['Geöffnet', $hours], config('shop.hours')),
                ['Adresse', config('shop.street').', '.config('shop.postal_code').' '.config('shop.city')],
            ],
            'Auftrag ansehen',
        );
    }

    public function kind(): string
    {
        return 'fertig';
    }

    protected function isStillRelevant(): bool
    {
        return $this->ticket->status === TicketStatus::Fertig
            && $this->ticket->statusChanges()->max('id') === $this->statusChangeId;
    }
}
