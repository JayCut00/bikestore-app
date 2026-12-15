<?php

namespace App\Console\Commands;

use App\Models\ApprovalSettings;
use App\Models\Ticket;
use App\Notifications\PartsDelayed;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sms:parts-delay')]
#[Description('Tell customers once when their bike has been waiting for parts for more than 3 days')]
class SendPartsDelaySms extends Command
{
    public function handle(): int
    {
        if (! ApprovalSettings::current()->sms_parts_delay) {
            $this->info('Switched off by the owner.');

            return self::SUCCESS;
        }

        $tickets = Ticket::query()
            ->delayedByParts()
            ->whereNull('parts_delay_sms_at')
            ->whereRelation('customer', 'sms_opt_in', true)
            ->with('customer')
            ->get();

        foreach ($tickets as $ticket) {
            $ticket->parts_delay_sms_at = now();
            // Not an edit by staff, so "zuletzt bearbeitet" stays as it is.
            $ticket->timestamps = false;
            $ticket->save();
            $ticket->customer->notify(new PartsDelayed($ticket));
        }

        $this->info("{$tickets->count()} message(s) queued.");

        return self::SUCCESS;
    }
}
