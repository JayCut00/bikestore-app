<?php

namespace App\Http\Requests;

use App\ApprovalItemType;
use App\Http\Requests\Concerns\PricesItems;
use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestItem;
use App\Models\User;
use App\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreApprovalRequestRequest extends FormRequest
{
    use PricesItems;

    public function authorize(): bool
    {
        return $this->user()->can('create', ApprovalRequest::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
            // On the shared tablet people pick their name; with a personal login we know who it is.
            'proposed_by' => [
                Rule::requiredIf($this->isSharedAccount()),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', Role::assignable()),
            ],
            ...$this->itemRules(),
        ];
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
                $this->checkItems($validator);

                $credits = collect($this->input('items'))->where('type', ApprovalItemType::Credit->value);
                if ($credits->count() === count($this->input('items'))) {
                    $validator->errors()->add('items', 'Bitte mindestens eine Arbeit oder ein Ersatzteil hinzufügen.');
                }
                if ($credits->duplicates('service_id')->isNotEmpty()) {
                    $validator->errors()->add('items', 'Eine Diagnose kann nur einmal angerechnet werden.');
                }
                $this->checkCredits($validator, $credits);
            },
        ];
    }

    /**
     * With the agreed work known, only a diagnosis the customer really pays for can be credited.
     *
     * @param  Collection<int, array<string, mixed>>  $credits
     */
    private function checkCredits(Validator $validator, Collection $credits): void
    {
        $ticket = $this->route('ticket');
        if (! $ticket->hasAgreedWork()) {
            return;
        }
        $agreed = $ticket->items->whereNull('removed_at');
        foreach ($credits as $index => $credit) {
            $lines = $agreed->where('service_id', $credit['service_id']);
            if ($lines->where('type', '!=', ApprovalItemType::Credit)->isEmpty() || $lines->contains('type', ApprovalItemType::Credit)) {
                $validator->errors()->add("items.{$index}", 'Diese Diagnose ist nicht vereinbart oder schon angerechnet.');
            }
        }
    }

    /**
     * @return Collection<int, ApprovalRequestItem>
     */
    public function items(): Collection
    {
        return $this->pricedItems()->map(fn (array $item): ApprovalRequestItem => new ApprovalRequestItem($item));
    }

    public function proposer(): User
    {
        return $this->isSharedAccount() ? User::findOrFail($this->integer('proposed_by')) : $this->user();
    }

    private function isSharedAccount(): bool
    {
        return $this->user()->role === Role::Workshop;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Bitte dem Kunden kurz erklären, warum die Arbeit nötig ist.',
            'proposed_by.*' => 'Bitte einen Namen aus der Liste wählen.',
            ...$this->itemMessages(),
        ];
    }
}
