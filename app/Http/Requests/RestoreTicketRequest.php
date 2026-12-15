<?php

namespace App\Http\Requests;

use App\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Restores a ticket's previous status state; used by the board's "Rückgängig" (undo).
 */
class RestoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('restore', $this->route('ticket'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'custom_status_id' => ['sometimes', 'nullable', 'integer', 'exists:custom_statuses,id'],
            'due_at' => ['present', 'nullable', 'date'],
            'parts_days' => ['present', 'nullable', 'integer', 'min:1', 'max:60'],
            'parts_eta' => ['present', 'nullable', 'date'],
            'status_changed_by' => ['present', 'nullable', 'integer', 'exists:users,id'],
        ];
    }
}
