<?php

namespace App\Http\Resources;

use App\Models\TicketStatusChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TicketStatusChange
 */
class TicketStatusChangeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'changed_at' => $this->changed_at?->format('Y-m-d\TH:i'),
            'undone_at' => $this->undone_at?->format('Y-m-d\TH:i'),
            'changed_by' => new UserResource($this->whenLoaded('changedBy')),
        ];
    }
}
