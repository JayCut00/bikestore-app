<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The customer's answer. Knowing the personal link is the authorization.
 */
class DecideApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The proposal the customer was looking at, so nobody answers a newer one unseen.
            'approval_request_id' => ['required', 'integer'],
            'decision' => ['required', 'in:approve,decline'],
            // Sent along by the confirmation step that showed the safety warning.
            'warning_shown' => ['nullable', 'boolean'],
        ];
    }
}
