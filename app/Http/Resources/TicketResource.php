<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array. Dates are local wall-clock values
     * ("YYYY-MM-DDTHH:mm"), matching the board's datetime-local inputs.
     * Internal notes are only included when loaded (ticket page), never for customers.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'custom_status' => new CustomStatusResource($this->whenLoaded('customStatus')),
            'subject' => $this->subject,
            'description' => $this->description,
            'priority' => $this->priority,
            'due_at' => $this->due_at?->format('Y-m-d\TH:i'),
            'parts_days' => $this->parts_days,
            'parts_eta' => $this->parts_eta?->toDateString(),
            'created_at' => $this->created_at?->format('Y-m-d\TH:i'),
            'updated_at' => $this->updated_at?->format('Y-m-d\TH:i'),
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'bike' => new BikeResource($this->whenLoaded('bike')),
            'mechanic' => new UserResource($this->whenLoaded('mechanic')),
            'status_changed_by' => new UserResource($this->whenLoaded('statusChangedBy')),
            'updated_by' => new UserResource($this->whenLoaded('updatedBy')),
            'items' => TicketItemResource::collection($this->whenLoaded('items')),
            'has_agreed_work' => $this->whenLoaded('items', fn (): bool => $this->hasAgreedWork()),
            'is_diagnosis' => $this->whenLoaded('items', fn (): bool => $this->isDiagnosis()),
            'agreed_cents' => $this->whenLoaded('items', fn (): int => $this->agreedCents()),
            'current_cents' => $this->whenLoaded('items', fn (): int => $this->currentCents()),
            'approval_requests' => ApprovalRequestResource::collection($this->whenLoaded('approvalRequests')),
            'customer_answer' => $this->whenLoaded('latestApprovalRequest', fn (): ?array => $this->customerAnswer()),
            'customer_url' => $this->whenLoaded('approvalRequests', fn (): string => $this->customerUrl()),
            'status_changes' => TicketStatusChangeResource::collection($this->whenLoaded('statusHistory')),
            'notes' => TicketNoteResource::collection($this->whenLoaded('notes')),
        ];
    }

    /**
     * @return array{status: string, decided_at: ?string}|null
     */
    private function customerAnswer(): ?array
    {
        $answered = $this->answeredByCustomer();

        return $answered === null ? null : [
            'status' => $answered->status->value,
            'decided_at' => $answered->decided_at?->format('Y-m-d\TH:i'),
        ];
    }
}
