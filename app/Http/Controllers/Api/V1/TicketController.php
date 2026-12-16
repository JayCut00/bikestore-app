<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Notifications\TicketCreated;
use App\TicketStatus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    /**
     * All tickets currently on the workshop board (not yet picked up).
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->onBoard()
            ->with(Ticket::BOARD_RELATIONS)
            ->orderBy('id')
            ->get();

        return TicketResource::collection($tickets);
    }

    /**
     * Open a new ticket; it always starts as "angenommen". The customer gets the personal link.
     */
    public function store(StoreTicketRequest $request): TicketResource
    {
        $ticket = Ticket::create([
            ...$request->validated(),
            'status' => TicketStatus::Angenommen,
            'updated_by' => $request->user()->id,
        ]);
        $ticket->customer->notify(new TicketCreated($ticket));

        return new TicketResource($ticket->load(Ticket::BOARD_RELATIONS));
    }

    /**
     * The ticket page, looked up by its number (e.g. "2026-0137").
     */
    public function show(Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return new TicketResource($ticket->load(Ticket::DETAIL_RELATIONS));
    }

    /**
     * Edit task, description, due date and mechanic; remembers who made the change.
     */
    public function update(UpdateTicketRequest $request, Ticket $ticket): TicketResource
    {
        $ticket->fill($request->validated());
        $ticket->updated_by = $request->user()->id;
        $ticket->save();

        return new TicketResource($ticket->load(Ticket::DETAIL_RELATIONS));
    }
}
