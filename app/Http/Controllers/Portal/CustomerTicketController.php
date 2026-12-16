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
        // Answered before a mechanic started: "Angenommen" again would look as if the answer got lost.
        $answerGiven = $status === TicketStatus::Angenommen ? $this->answerTo($approvalRequest) : null;

        return $this->privatePage(response()->view('components.portal.ticket', [
            'ticket' => $ticket,
            'status' => $status,
            'answerGiven' => $answerGiven,
            'subline' => $this->sublineFor($ticket, $answerGiven ? TicketStatus::InArbeit : $status),
            'due' => $this->dueFor($ticket, $status),
            'timeline' => $ticket->customerTimeline($answerGiven ? TicketStatus::Freigabe : $status),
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
     * What the page shows instead of the status right after the customer answered.
     *
     * @return array{chip: string, label: string, headline: string, date: ?Carbon}|null
     */
    private function answerTo(?ApprovalRequest $approvalRequest): ?array
    {
        return match ($approvalRequest?->status) {
            ApprovalStatus::Approved => [
                'chip' => 'freigegeben',
                'label' => 'Freigegeben',
                'headline' => 'Danke für Ihre Freigabe',
                'date' => $approvalRequest->decided_at,
            ],
            ApprovalStatus::Declined => [
                'chip' => 'abgelehnt',
                'label' => 'Zusatzarbeit abgelehnt',
                'headline' => 'Danke für Ihre Rückmeldung',
                'date' => $approvalRequest->decided_at,
            ],
            default => null,
        };
    }

    /**
     * The date box next to the bike, as in the approved design; null hides it.
     *
     * @return array{label: string, value: string, isOpen?: bool}|null
     */
    private function dueFor(Ticket $ticket, TicketStatus $status): ?array
    {
        $date = $ticket->due_at ? $this->dayAndTime($ticket->due_at) : null;
        $readySince = $ticket->statusSince();

        // Approved extra work clears the promised date until staff set a new one.
        if (
            ! $date && in_array($status, [TicketStatus::Angenommen, TicketStatus::InArbeit], true)
            && $ticket->items->whereNotNull('approval_request_id')->isNotEmpty()
        ) {
            return ['label' => 'Fertig bis', 'value' => 'Wird noch bekannt gegeben', 'isOpen' => true];
        }

        return match ($status) {
            TicketStatus::Angenommen => $date ? ['label' => 'Geplant für', 'value' => $date] : null,
            TicketStatus::InArbeit => $date ? ['label' => 'Fertig bis', 'value' => $date] : null,
            TicketStatus::Freigabe => ['label' => 'Geplant für', 'value' => 'Wird nach Ihrer Freigabe bekannt gegeben.'],
            TicketStatus::Teile => match (true) {
                $ticket->parts_eta === null => null,
                $ticket->readyAfterParts() === null => ['label' => 'Teile erwartet', 'value' => 'verspätet'],
                default => ['label' => 'Fertig bis', 'value' => $ticket->readyAfterParts()->format('d.m.')],
            },
            TicketStatus::Fertig => $readySince ? ['label' => 'Fertig seit', 'value' => $this->dayAndTime($readySince)] : null,
            default => null,
        };
    }

    private function sublineFor(Ticket $ticket, TicketStatus $status): ?string
    {
        if ($status === TicketStatus::Teile && $ticket->readyAfterParts()) {
            return "Die Lieferung erwarten wir am {$ticket->parts_eta->format('d.m.')} {$status->customerSubline()}";
        }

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
