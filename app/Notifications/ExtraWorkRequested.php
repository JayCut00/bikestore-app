<?php

namespace App\Notifications;

use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestItem;
use App\Models\Customer;
use Illuminate\Notifications\Messages\MailMessage;

class ExtraWorkRequested extends TicketNotification
{
    public function __construct(public ApprovalRequest $approvalRequest)
    {
        parent::__construct($approvalRequest->ticket);
    }

    public function smsText(): string
    {
        return "Kettenblatt: Für Ihr Fahrrad brauchen wir Ihre Freigabe. Details und Preise: {$this->ticket->customerUrl()}";
    }

    public function toMail(Customer $customer): MailMessage
    {
        return $this->mailMessage(
            $customer,
            'Wir brauchen Ihre Freigabe',
            ['Bei der Arbeit an Ihrem Fahrrad ist uns etwas aufgefallen:', $this->approvalRequest->reason, 'Bitte entscheiden Sie auf Ihrer persönlichen Seite, ob wir das erledigen sollen.'],
            [
                ...$this->approvalRequest->items->map(fn (ApprovalRequestItem $item): array => [$item->name, ApprovalRequestItem::euro($item->price_cents)]),
                ['Summe inkl. 19 % MwSt. (voraussichtlich)', ApprovalRequestItem::euro($this->approvalRequest->totalCents())],
            ],
            'Ansehen und entscheiden',
        );
    }

    public function kind(): string
    {
        return 'zusatzarbeit';
    }

    protected function isStillRelevant(): bool
    {
        return $this->approvalRequest->isAwaitingCustomer();
    }
}
