<?php

namespace App\Http\Resources;

use App\Models\CustomStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustomStatus
 */
class CustomStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'status' => $this->status->value,
            'sort' => $this->sort,
            'active' => $this->active,
            'tickets_count' => $this->whenCounted('tickets'),
        ];
    }
}
