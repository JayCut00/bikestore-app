<?php

namespace App\Http\Controllers;

use App\ApprovalItemType;
use App\Models\Ticket;
use App\Models\TicketItem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * The printed slip ("Auftragsbeleg"): A4 landscape, torn in two. The left half hangs on the
 * handlebar where anyone can read it, so it only gets the customer's last name.
 */
class TicketSlipController extends Controller
{
    public function __invoke(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['customer', 'bike', 'items']);
        $work = $ticket->items->filter(fn (TicketItem $item): bool => ! $item->removed_at && $item->type !== ApprovalItemType::Credit);

        return view('slip', [
            'number' => $ticket->number,
            'lastName' => $ticket->customer->last_name,
            'work' => $work->map(fn (TicketItem $item): string => $item->label())->values(),
            'ticket' => $ticket,
            // Long lists get a smaller type size, so the slip always stays on one page.
            'size' => match (true) {
                $ticket->items->count() > 11 => 'small',
                $ticket->items->count() > 6 => 'medium',
                default => 'large',
            },
        ]);
    }
}
