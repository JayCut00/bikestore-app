<?php

namespace App\Http\Resources;

use App\Models\ApprovalSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApprovalSettings
 */
class ApprovalSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'part_limit_cents' => $this->part_limit_cents,
            'total_limit_cents' => $this->total_limit_cents,
            'review_apprentice' => $this->review_apprentice,
            'review_motor_or_battery' => $this->review_motor_or_battery,
            'sms_parts_delay' => $this->sms_parts_delay,
        ];
    }
}
