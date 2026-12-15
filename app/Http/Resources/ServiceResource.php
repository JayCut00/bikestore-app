<?php

namespace App\Http\Resources;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * For the workshop only: `remark` and `quantity_hint` are internal and never go to customers.
 *
 * @mixin Service
 */
class ServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'name' => $this->name,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            'price_type' => $this->price_type->value,
            'price_type_label' => $this->price_type->label(),
            'additional_unit_price_cents' => $this->additional_unit_price_cents,
            'hint_above_quantity' => $this->hint_above_quantity,
            'quantity_hint' => $this->quantity_hint,
            'parts_included' => $this->parts_included,
            'safety_relevance' => $this->safety_relevance->value,
            'safety_relevance_label' => $this->safety_relevance->label(),
            'credited_on_repair' => $this->credited_on_repair,
            'concerns_motor_or_battery' => $this->concerns_motor_or_battery,
            'remark' => $this->remark,
            'active' => $this->active,
        ];
    }
}
