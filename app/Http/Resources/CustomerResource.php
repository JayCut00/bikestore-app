<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => "{$this->first_name} {$this->last_name}",
            'short_name' => mb_substr($this->first_name, 0, 1).". {$this->last_name}",
            'email' => $this->email,
            'phone' => $this->phone,
            'sms_opt_in' => $this->sms_opt_in,
            'street' => $this->street,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'bike' => new BikeResource($this->whenLoaded('bike')),
            'bikes' => BikeResource::collection($this->whenLoaded('bikes')),
        ];
    }
}
