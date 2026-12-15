<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketNoteRequest;
use App\Http\Resources\TicketNoteResource;
use App\Models\Ticket;

class TicketNoteController extends Controller
{
    /**
     * Add an internal note; the author is the logged-in user.
     */
    public function store(StoreTicketNoteRequest $request, Ticket $ticket): TicketNoteResource
    {
        $note = $ticket->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return new TicketNoteResource($note->load('author'));
    }
}
