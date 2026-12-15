<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Customer::class);
    }

    /**
     * Get the validation rules that apply to the request. A first bike may be sent along.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...self::customerRules(),
            'bike' => ['nullable', 'array'],
            ...StoreBikeRequest::bikeRules('bike.', isRequired: false),
        ];
    }

    /**
     * Name plus email or phone: without email the customer is reached by SMS.
     *
     * @return array<string, array<mixed>>
     */
    public static function customerRules(?Customer $ignoreCustomer = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($ignoreCustomer)],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30'],
            'street' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::customerMessages();
    }

    /**
     * @return array<string, string>
     */
    public static function customerMessages(): array
    {
        return [
            'email.required_without' => 'Bitte E-Mail oder Telefonnummer angeben.',
            'phone.required_without' => 'Bitte E-Mail oder Telefonnummer angeben.',
            'email.unique' => 'Diese E-Mail-Adresse gehört schon zu einem Kunden.',
        ];
    }
}
