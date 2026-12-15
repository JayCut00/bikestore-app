<?php

namespace App\Http\Controllers\Portal;

use App\ApprovalItemType;
use App\ApprovalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\DecideApprovalRequest;
use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestItem;
use App\Models\Ticket;
use App\TicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * The customer's page behind the personal link, without logging in.
 */
class CustomerTicketController extends Controller
{
    /**
     * "?antwort=freigeben" or "?antwort=ablehnen" shows the confirmation, the second of the two taps.
     */
    public function show(Request $request, Ticket $ticket): Response
    {
        if ($ticket->isCustomerLinkExpired()) {
            return $this->privatePage(response()->view('components.portal.expired', status: 410));
        }

        $ticket->load(['customer', 'bike', 'items', 'statusChanges']);
        // The customer only ever sees proposals that were sent.
        $approvalRequest = $ticket->approvalRequests()
            ->whereIn('status', [ApprovalStatus::Sent, ApprovalStatus::Approved, ApprovalStatus::Declined])
            ->with('items')
            ->first()
            ?->setRelation('ticket', $ticket);

        $isAwaitingAnswer = $approvalRequest?->isAwaitingCustomer() ?? false;
        // Without an open question, "your approval is needed" would only confuse the customer.
        $status = $ticket->status === TicketStatus::Freigabe && ! $isAwaitingAnswer ? TicketStatus::InArbeit : $ticket->status;

        return $this->privatePage(response()->view('components.portal.ticket', [
            'ticket' => $ticket,
            'status' => $status,
            'subline' => $this->sublineFor($ticket, $status),
            'due' => $this->dueFor($ticket, $status),
            'timeline' => $ticket->customerTimeline($status),
            'approvalRequest' => $approvalRequest,
            'total' => ApprovalRequestItem::euro($approvalRequest?->totalCents() ?? 0),
            'hasParts' => $approvalRequest?->items->contains('type', ApprovalItemType::Part) ?? false,
            'isAwaitingAnswer' => $isAwaitingAnswer,
            'answer' => in_array($request->query('antwort'), ['freigeben', 'ablehnen'], true) ? $request->query('antwort') : null,
            'safetyWarning' => $approvalRequest?->isSafetyCritical() ? ApprovalRequest::SAFETY_WARNING : null,
        ]));
    }

    public function decide(DecideApprovalRequest $request, Ticket $ticket): RedirectResponse
    {
        $page = redirect()->route('customer.ticket', $ticket->public_token);
        $approvalRequest = $ticket->approvalRequests()->find($request->integer('approval_request_id'));

        if (! $approvalRequest?->isAwaitingCustomer()) {
            return $page->with('notice', 'Dieses Angebot ist nicht mehr aktuell. Hier sehen Sie den neuesten Stand.');
        }

        $isApproved = $request->validated('decision') === 'approve';
        if (! $isApproved && $approvalRequest->isSafetyCritical() && ! $request->boolean('warning_shown')) {
            return redirect()->route('customer.ticket', [$ticket->public_token, 'antwort' => 'ablehnen']);
        }

        $approvalRequest->decideByCustomer($isApproved);

        return $page;
    }

    /**
     * The date box next to the bike, as in the approved design; null hides it.
     *
     * @return array{label: string, value: string}|null
     */
    private function dueFor(Ticket $ticket, TicketStatus $status): ?array
    {
        $date = $ticket->due_at ? $this->dayAndTime($ticket->due_at) : null;
        $readySince = $ticket->statusSince();

        return match ($status) {
            TicketStatus::Angenommen => $date ? ['label' => 'Geplant für', 'value' => $date] : null,
            TicketStatus::InArbeit => $date ? ['label' => 'Fertig bis', 'value' => $date] : null,
            TicketStatus::Freigabe => ['label' => 'Geplant für', 'value' => '2 Werktage nach Freigabe'],
            TicketStatus::Teile => $ticket->parts_eta
                ? ['label' => 'Teile erwartet', 'value' => $ticket->parts_eta->isBefore(today()) ? 'verspätet' : $ticket->parts_eta->format('d.m.')]
                : null,
            TicketStatus::Fertig => $readySince ? ['label' => 'Fertig seit', 'value' => $this->dayAndTime($readySince)] : null,
            default => null,
        };
    }

    private function sublineFor(Ticket $ticket, TicketStatus $status): ?string
    {
        return $status === TicketStatus::Abgeholt && $ticket->closed_at
            ? "Ihr Fahrrad wurde am {$ticket->closed_at->format('d.m.Y')} um {$ticket->closed_at->format('H:i')} abgeholt."
            : $status->customerSubline();
    }

    /**
     * "Heute, 16:30", "Morgen, 09:00", "Gestern, 18:00" or "16.12., 12:00"
     */
    private function dayAndTime(Carbon $date): string
    {
        $day = match (true) {
            $date->isToday() => 'Heute',
            $date->isTomorrow() => 'Morgen',
            $date->isYesterday() => 'Gestern',
            default => $date->format('d.m.'),
        };

        return "{$day}, {$date->format('H:i')}";
    }

    /**
     * Keeps the personal link out of search engines, caches and other sites' logs.
     */
    private function privatePage(Response $response): Response
    {
        return $response->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
