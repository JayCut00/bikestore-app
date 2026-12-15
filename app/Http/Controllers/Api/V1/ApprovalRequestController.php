<?php

namespace App\Http\Controllers\Api\V1;

use App\ApprovalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewApprovalRequestRequest;
use App\Http\Requests\StoreApprovalRequestRequest;
use App\Http\Resources\ApprovalRequestResource;
use App\Http\Resources\TicketResource;
use App\Models\ApprovalRequest;
use App\Models\Ticket;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ApprovalRequestController extends Controller
{
    /**
     * Proposals the owner still has to check, oldest first.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('review', ApprovalRequest::class);

        $approvalRequests = ApprovalRequest::query()
            ->where('status', ApprovalStatus::InReview)
            ->with(['items', 'proposer', 'ticket.customer', 'ticket.bike'])
            ->orderBy('id')
            ->get();

        return ApprovalRequestResource::collection($approvalRequests);
    }

    /**
     * Propose extra work; it goes straight to the customer unless the owner has to check it.
     */
    public function store(StoreApprovalRequestRequest $request, Ticket $ticket): TicketResource
    {
        ApprovalRequest::propose($ticket, $request->user(), $request->proposer(), $request->validated('reason'), $request->items());

        return $this->ticketPage($ticket);
    }

    public function review(ReviewApprovalRequestRequest $request, ApprovalRequest $approvalRequest): TicketResource
    {
        if ($request->boolean('approved')) {
            $approvalRequest->approveByOwner($request->user());
        } else {
            $approvalRequest->rejectByOwner($request->user(), $request->validated('note'));
        }

        return $this->ticketPage($approvalRequest->ticket);
    }

    public function withdraw(ApprovalRequest $approvalRequest): TicketResource
    {
        Gate::authorize('withdraw', $approvalRequest);
        $approvalRequest->withdraw(request()->user());

        return $this->ticketPage($approvalRequest->ticket);
    }

    private function ticketPage(Ticket $ticket): TicketResource
    {
        return new TicketResource($ticket->fresh(Ticket::DETAIL_RELATIONS));
    }
}
