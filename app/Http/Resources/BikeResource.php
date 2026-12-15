<?php

namespace App\Http\Resources;

use App\Models\Bike;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Bike
 */
class BikeResource extends JsonResource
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
            'customer_id' => $this->customer_id,
            'brand' => $this->brand,
            'model' => $this->model,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'color' => $this->color->value,
            'color_hex' => $this->color->hex(),
            'frame_size' => $this->frame_size,
            'wheel_size' => $this->wheel_size,
            'frame_number' => $this->frame_number,
            'motor_system' => $this->motor_system,
            'battery_type' => $this->battery_type,
            'notes' => $this->notes,
        ];
    }
}
