<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketItemsRequest;
use App\Http\Requests\UpdateTicketItemRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketItem;
use Illuminate\Support\Facades\DB;

class TicketItemController extends Controller
{
    /**
     * Write down the work agreed at drop-off.
     */
    public function store(StoreTicketItemsRequest $request, Ticket $ticket): TicketResource
    {
        DB::transaction(fn () => $ticket->items()->saveMany($request->items()));

        return new TicketResource($ticket->fresh(Ticket::DETAIL_RELATIONS));
    }

    /**
     * Lower or drop one line; the agreed price stays on record.
     */
    public function update(UpdateTicketItemRequest $request, TicketItem $ticketItem): TicketResource
    {
        $ticketItem->update([
            'price_cents' => $request->integer('price_cents'),
            'removed_at' => $request->boolean('removed') ? ($ticketItem->removed_at ?? now()) : null,
            'adjusted_by' => $request->user()->id,
        ]);

        return new TicketResource($ticketItem->ticket->fresh(Ticket::DETAIL_RELATIONS));
    }
}
