<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('customer'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return StoreCustomerRequest::customerRules($this->route('customer'));
    }

    /**
     * Fields that are not sent keep their value, so check what the customer ends up with.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $customer = $this->route('customer');
                StoreCustomerRequest::checkSmsNumber(
                    $validator,
                    $this->boolean('sms_opt_in', $customer->sms_opt_in),
                    $this->input('phone', $customer->phone),
                );
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return StoreCustomerRequest::customerMessages();
    }
}
