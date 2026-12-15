<?php

namespace App\Http\Requests;

use App\Models\ApprovalRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateApprovalSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', ApprovalRequest::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'part_limit_cents' => ['required', 'integer', 'min:0', 'max:1000000'],
            'total_limit_cents' => ['required', 'integer', 'min:0', 'max:1000000'],
            'review_apprentice' => ['required', 'boolean'],
            'review_motor_or_battery' => ['required', 'boolean'],
            'sms_parts_delay' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'part_limit_cents.*' => 'Bitte ein gültiges Limit für Ersatzteile eingeben.',
            'total_limit_cents.*' => 'Bitte ein gültiges Limit für die Gesamtsumme eingeben.',
        ];
    }
}
