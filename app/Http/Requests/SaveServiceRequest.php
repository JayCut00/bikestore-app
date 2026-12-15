<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\PriceType;
use App\SafetyRelevance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adds a service to the price list or edits one; both always send the whole service.
 */
class SaveServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->route('service');

        return $service
            ? $this->user()->can('update', $service)
            : $this->user()->can('create', Service::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:80', Rule::unique('services')->ignore($this->route('service'))],
            'description' => ['nullable', 'string', 'max:255'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:1000000'],
            'price_type' => ['required', Rule::enum(PriceType::class)],
            'additional_unit_price_cents' => ['nullable', 'integer', 'min:0', 'max:1000000', Rule::prohibitedIf($this->input('price_type') === PriceType::Hourly->value)],
            'hint_above_quantity' => ['nullable', 'integer', 'min:1', 'max:99', 'required_with:quantity_hint'],
            'quantity_hint' => ['nullable', 'string', 'max:255', 'required_with:hint_above_quantity'],
            'parts_included' => ['required', 'boolean'],
            'safety_relevance' => ['required', Rule::enum(SafetyRelevance::class)],
            'credited_on_repair' => ['required', 'boolean'],
            'concerns_motor_or_battery' => ['required', 'boolean'],
            'remark' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Bitte eine Kategorie eingeben.',
            'name.required' => 'Bitte einen Namen eingeben.',
            'name.unique' => 'Diese Leistung gibt es schon in der Preisliste.',
            'price_cents.*' => 'Bitte einen gültigen Preis eingeben (0 bis 10.000 €).',
            'additional_unit_price_cents.*' => 'Bitte einen gültigen Preis für jede weitere Einheit eingeben (nicht bei „pro Stunde“).',
            'hint_above_quantity.*' => 'Bitte eingeben, ab welcher Menge der Hinweis erscheint (1–99).',
            'quantity_hint.required_with' => 'Bitte den Hinweistext eingeben.',
        ];
    }
}
