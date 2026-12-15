<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeTicketStatusRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Notifications\BikeReady;
use App\TicketStatus;

class TicketStatusController extends Controller
{
    /**
     * Move a ticket to another status and/or sub-status, applying the workshop rules for parts
     * and due dates, and record which staff member made the change.
     */
    public function __invoke(ChangeTicketStatusRequest $request, Ticket $ticket): TicketResource
    {
        $newStatus = $request->enum('status', TicketStatus::class);

        if ($request->ordersParts()) {
            // Parts ordered: the promised date is cleared until the parts arrive.
            $partsDays = $request->integer('parts_days');
            $ticket->parts_days = $partsDays;
            $ticket->parts_eta = today()->addDays($partsDays);
            $ticket->due_at = null;
            $ticket->parts_delay_sms_at = null;
        } elseif ($request->changesColumn() && $request->filled('due_at')) {
            $ticket->due_at = $request->date('due_at');
        }

        $ticket->status = $newStatus;
        // No sub-status sent means the plain column, so an old sub-status never lingers.
        $ticket->custom_status_id = $request->input('custom_status_id');
        $ticket->status_changed_by = $request->integer('changed_by');
        $ticket->closed_at = $newStatus === TicketStatus::Abgeholt ? now() : null;
        $ticket->save();

        if ($ticket->wasChanged('status') && $newStatus === TicketStatus::Fertig) {
            $ticket->customer->notify(new BikeReady($ticket, $ticket->statusChanges()->max('id')));
        }

        return new TicketResource($ticket->load(Ticket::BOARD_RELATIONS));
    }
}
