<?php

namespace App\Http\Resources;

use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApprovalRequest
 */
class ApprovalRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'reason' => $this->reason,
            'review_reasons' => $this->reviewReasonLabels(),
            'review_note' => $this->review_note,
            'proposed_by' => $this->proposer?->name,
            'created_at' => $this->created_at?->format('Y-m-d\TH:i'),
            'sent_at' => $this->sent_at?->format('Y-m-d\TH:i'),
            'decided_at' => $this->decided_at?->format('Y-m-d\TH:i'),
            'total_cents' => $this->totalCents(),
            'items' => $this->items->map(fn (ApprovalRequestItem $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'detail' => $item->detail(),
                'price_cents' => $item->price_cents,
                'safety_critical' => $item->safety_critical,
            ]),
            'ticket' => new TicketResource($this->whenLoaded('ticket')),
        ];
    }
}
