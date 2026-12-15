<?php

namespace App\Http\Requests;

use App\Models\CustomStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCustomStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->customStatus());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return StoreCustomStatusRequest::customStatusRules();
    }

    /**
     * A sub-status in use stays in its column, so no ticket silently ends up in another column.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $customStatus = $this->customStatus();
                $isMoving = $this->input('status') !== $customStatus->status->value;

                if ($isMoving && $customStatus->tickets()->exists()) {
                    $validator->errors()->add('status', 'Wird noch von Tickets verwendet und kann nicht in eine andere Spalte verschoben werden.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return (new StoreCustomStatusRequest)->messages();
    }

    private function customStatus(): CustomStatus
    {
        return $this->route('custom_status');
    }
}
