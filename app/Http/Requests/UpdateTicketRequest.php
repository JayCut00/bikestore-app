<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Role;
use App\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edit a ticket's details on the ticket page. Status changes go through ChangeTicketStatusRequest.
 */
class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->ticket());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isWaitingForParts = $this->ticket()->status === TicketStatus::Teile;

        return [
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mechanic_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', Role::assignable())],
            // While waiting for parts there is no promised date; it is set when the parts arrive.
            // After approved extra work the date may stay open, but a date once set cannot be emptied.
            'due_at' => $isWaitingForParts ? ['prohibited'] : [Rule::requiredIf($this->ticket()->due_at !== null), 'nullable', 'date'],
        ];
    }

    private function ticket(): Ticket
    {
        return $this->route('ticket');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_at.prohibited' => 'Fertig-bis wird gesetzt, sobald die Teile da sind.',
            'mechanic_id.exists' => 'Bitte einen Mechaniker aus der Liste wählen.',
        ];
    }
}
