<?php

namespace App\Http\Requests;

use App\ApprovalItemType;
use App\Http\Requests\Concerns\PricesItems;
use App\Models\Ticket;
use App\Models\TicketItem;
use App\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/**
 * The work agreed with the customer at drop-off. It can be set once; anything on top is extra work.
 */
class StoreTicketItemsRequest extends FormRequest
{
    use PricesItems;

    public function authorize(): bool
    {
        return $this->user()->can('agreeWork', $this->ticket());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->itemRules();
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                if ($this->ticket()->status === TicketStatus::Abgeholt) {
                    $validator->errors()->add('items', 'Das Fahrrad ist schon abgeholt.');
                } elseif ($this->ticket()->hasAgreedWork()) {
                    $validator->errors()->add('items', 'Die Arbeiten sind schon vereinbart. Mehr Arbeit bitte als Zusatzarbeit vorschlagen.');
                }
                $this->checkItems($validator);

                $types = collect($this->input('items'))->pluck('type');
                if ($types->contains(ApprovalItemType::Credit->value)) {
                    $validator->errors()->add('items', 'Eine Diagnose wird erst mit der Reparatur angerechnet.');
                }
                if ($types->contains(ApprovalItemType::CustomLabour->value) && $this->user()->cannot('adjustWork', $this->ticket())) {
                    $validator->errors()->add('items', 'Arbeiten außerhalb der Preisliste kann nur Jonas festlegen.');
                }
            },
        ];
    }

    /**
     * @return Collection<int, TicketItem>
     */
    public function items(): Collection
    {
        return $this->pricedItems()->map(fn (array $item): TicketItem => new TicketItem([
            ...$item,
            'agreed_price_cents' => $item['price_cents'],
        ]));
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
        return $this->itemMessages();
    }
}
