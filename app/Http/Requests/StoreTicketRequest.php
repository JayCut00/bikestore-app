<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'bike_id' => [
                'required',
                'integer',
                Rule::exists('bikes', 'id')->where('customer_id', $this->integer('customer_id')),
            ],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mechanic_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', Role::assignable())],
            'due_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bike_id.exists' => 'Dieses Fahrrad gehört nicht zum gewählten Kunden.',
            'mechanic_id.exists' => 'Bitte einen Mechaniker aus der Liste wählen.',
        ];
    }
}
