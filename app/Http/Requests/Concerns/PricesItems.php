<?php

namespace App\Http\Requests\Concerns;

use App\ApprovalItemType;
use App\Models\Service;
use App\PriceType;
use App\SafetyRelevance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Lines of work chosen from the price list or entered by hand, for agreed and extra work alike.
 */
trait PricesItems
{
    /** @var Collection<int, Service>|null */
    private ?Collection $services = null;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'list', 'max:30'],
            'items.*.type' => ['required', Rule::enum(ApprovalItemType::class)],
            'items.*.service_id' => ['nullable', 'integer'],
            'items.*.name' => ['nullable', 'string', 'max:80'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'items.*.price_cents' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'items.*.safety_critical' => ['nullable', 'boolean'],
            'items.*.concerns_motor_or_battery' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function itemMessages(): array
    {
        return [
            'items.required' => 'Bitte mindestens eine Arbeit oder ein Ersatzteil hinzufügen.',
            'items.*.price_cents.*' => 'Bitte einen gültigen Preis eingeben (höchstens 10.000 €).',
            'items.*.quantity.*' => 'Bitte eine Menge von 1 bis 99 eingeben.',
        ];
    }

    private function checkItems(Validator $validator): void
    {
        foreach ($this->input('items') as $index => $item) {
            if ($message = $this->problemWith($item)) {
                $validator->errors()->add("items.{$index}", $message);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function problemWith(array $item): ?string
    {
        $type = ApprovalItemType::from($item['type']);

        if (in_array($type, [ApprovalItemType::Part, ApprovalItemType::CustomLabour], true)) {
            return blank($item['name'] ?? null) || ! isset($item['price_cents']) || (int) $item['price_cents'] === 0
                ? 'Bitte Bezeichnung und Preis eingeben.'
                : null;
        }

        $service = $this->serviceFor($item);
        if (! $service) {
            return 'Diese Leistung ist nicht mehr in der Preisliste.';
        }
        if ($type === ApprovalItemType::Credit) {
            return $service->credited_on_repair ? null : "„{$service->name}“ kann nicht angerechnet werden.";
        }
        if ($service->price_type === PriceType::From
            && (int) ($item['price_cents'] ?? 0) < $service->priceForQuantity($this->quantityOf($item))) {
            return "Der Preis für „{$service->name}“ liegt unter dem Mindestpreis.";
        }
        if ($service->safety_relevance === SafetyRelevance::Depends && ! isset($item['safety_critical'])) {
            return "Bitte wählen, ob „{$service->name}“ hier sicherheitsrelevant ist.";
        }

        return null;
    }

    /**
     * The validated items with names and prices taken from the price list, never from the browser.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function pricedItems(): Collection
    {
        return collect($this->validated('items'))->map(function (array $item): array {
            $type = ApprovalItemType::from($item['type']);
            $quantity = $this->quantityOf($item);

            if (in_array($type, [ApprovalItemType::Part, ApprovalItemType::CustomLabour], true)) {
                // Custom labour is one total price; a part has a price per piece.
                $quantity = $type === ApprovalItemType::Part ? $quantity : 1;

                return [
                    'type' => $type,
                    'name' => $item['name'],
                    'quantity' => $quantity,
                    'is_hourly' => false,
                    'price_cents' => $item['price_cents'] * $quantity,
                    'safety_critical' => $item['safety_critical'] ?? false,
                    'concerns_motor_or_battery' => $item['concerns_motor_or_battery'] ?? false,
                ];
            }

            $service = $this->serviceFor($item);
            $isCredit = $type === ApprovalItemType::Credit;

            return [
                'service_id' => $service->id,
                'type' => $type,
                'name' => $service->name,
                'quantity' => $isCredit ? 1 : $quantity,
                'is_hourly' => $service->price_type === PriceType::Hourly,
                'price_cents' => match (true) {
                    $isCredit => -$service->price_cents,
                    $service->price_type === PriceType::From => $item['price_cents'],
                    default => $service->priceForQuantity($quantity),
                },
                'safety_critical' => ! $isCredit && match ($service->safety_relevance) {
                    SafetyRelevance::Yes => true,
                    SafetyRelevance::No => false,
                    SafetyRelevance::Depends => (bool) $item['safety_critical'],
                },
                'concerns_motor_or_battery' => ! $isCredit && $service->concerns_motor_or_battery,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function quantityOf(array $item): int
    {
        return (int) ($item['quantity'] ?? 1);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function serviceFor(array $item): ?Service
    {
        $this->services ??= Service::query()
            ->where('active', true)
            ->findMany(collect($this->input('items'))->pluck('service_id')->filter())
            ->keyBy('id');

        return $this->services->get($item['service_id'] ?? null);
    }
}
