<?php

namespace App\Http\Requests;

use App\ApprovalItemType;
use App\Models\TicketItem;
use App\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The owner lowers the price of agreed work or drops it. Going above the agreed price needs the customer.
 */
class UpdateTicketItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('adjustWork', $this->ticketItem()->ticket);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'price_cents' => ['required', 'integer', 'min:0', 'max:'.max(0, $this->ticketItem()->agreed_price_cents)],
            'removed' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->ticketItem()->ticket->status === TicketStatus::Abgeholt) {
                    $validator->errors()->add('price_cents', 'Das Fahrrad ist schon abgeholt.');
                } elseif ($this->ticketItem()->type === ApprovalItemType::Credit) {
                    $validator->errors()->add('price_cents', 'Eine Anrechnung kann nicht geändert werden.');
                }
            },
        ];
    }

    private function ticketItem(): TicketItem
    {
        return $this->route('ticketItem');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price_cents.max' => 'Teurer geht nur mit Zustimmung des Kunden. Bitte als Zusatzarbeit vorschlagen.',
            'price_cents.*' => 'Bitte einen gültigen Preis eingeben.',
        ];
    }
}
