<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\TicketStatus;

class TicketRestoreController extends Controller
{
    /**
     * Restore a ticket's status, dates and who changed it (undo of a status change).
     */
    public function __invoke(RestoreTicketRequest $request, Ticket $ticket): TicketResource
    {
        $ticket->fill($request->validated());
        $ticket->closed_at = $ticket->status === TicketStatus::Abgeholt ? ($ticket->closed_at ?? now()) : null;
        $ticket->save();
        if ($ticket->wasChanged('status')) {
            $ticket->forgetUndoneStatus();
        }

        return new TicketResource($ticket->load(Ticket::BOARD_RELATIONS));
    }
}
