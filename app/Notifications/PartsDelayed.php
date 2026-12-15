<?php

namespace App\Notifications;

use App\Models\ApprovalSettings;
use App\TicketStatus;

class PartsDelayed extends TicketNotification
{
    public function smsText(): string
    {
        $eta = $this->ticket->parts_eta;
        $state = $eta !== null && $eta->gte(today())
            ? "sind noch unterwegs, voraussichtlich bis {$eta->format('d.m.')}"
            : 'sind leider noch nicht da.';

        return "Kettenblatt: Die Teile für Ihr Fahrrad {$state} Wir melden uns, sobald Ihr Fahrrad fertig ist.";
    }

    public function kind(): string
    {
        return 'teile-verzoegert';
    }

    protected function isStillRelevant(): bool
    {
        return $this->ticket->status === TicketStatus::Teile && ApprovalSettings::current()->sms_parts_delay;
    }
}
