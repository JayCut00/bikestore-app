<?php

namespace App\Http\Resources;

use App\ApprovalItemType;
use App\Models\TicketItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TicketItem
 */
class TicketItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label(),
            'agreed_price_cents' => $this->agreed_price_cents,
            'price_cents' => $this->price_cents,
            'current_cents' => $this->currentCents(),
            'removed' => $this->removed_at !== null,
            'is_reduced' => $this->isReduced(),
            'is_extra' => $this->approval_request_id !== null,
            'is_credit' => $this->type === ApprovalItemType::Credit,
        ];
    }
}
