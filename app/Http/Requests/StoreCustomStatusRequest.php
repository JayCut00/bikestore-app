<?php

namespace App\Http\Requests;

use App\Models\CustomStatus;
use App\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CustomStatus::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::customStatusRules();
    }

    /**
     * Shared rules for creating and editing a sub-status. "abgeholt" has no column on the board.
     *
     * @return array<string, array<mixed>>
     */
    public static function customStatusRules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'status' => ['required', Rule::enum(TicketStatus::class)->except([TicketStatus::Abgeholt])],
            'sort' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Bitte eine Bezeichnung eingeben.',
            'label.max' => 'Die Bezeichnung darf höchstens 40 Zeichen lang sein.',
            'status.required' => 'Bitte eine Spalte wählen.',
        ];
    }
}
