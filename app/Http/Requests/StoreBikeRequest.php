<?php

namespace App\Http\Requests;

use App\BikeColor;
use App\BikeType;
use App\Models\Bike;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBikeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Bike::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::bikeRules();
    }

    /**
     * Bike rules, also used for the first bike when creating a customer.
     * Only brand, type and colour are required (§3.1); the rest is completed at drop-off.
     *
     * @return array<string, array<mixed>>
     */
    public static function bikeRules(string $prefix = '', bool $isRequired = true): array
    {
        // A nested bike ("bike.brand") is only required when the "bike" object is sent at all.
        $required = $isRequired ? 'required' : 'required_with:'.rtrim($prefix, '.');

        return [
            "{$prefix}brand" => [$required, 'string', 'max:100'],
            "{$prefix}model" => ['nullable', 'string', 'max:100'],
            "{$prefix}type" => [$required, Rule::enum(BikeType::class)],
            "{$prefix}color" => [$required, Rule::enum(BikeColor::class)],
            "{$prefix}frame_size" => ['nullable', 'integer', 'min:30', 'max:70'],
            "{$prefix}wheel_size" => ['nullable', Rule::in(Bike::WHEEL_SIZES)],
            "{$prefix}frame_number" => ['nullable', 'string', 'max:50'],
            "{$prefix}motor_system" => ['nullable', 'string', 'max:100'],
            "{$prefix}battery_type" => ['nullable', 'string', 'max:100'],
            "{$prefix}notes" => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::bikeMessages();
    }

    /**
     * @return array<string, string>
     */
    public static function bikeMessages(string $prefix = ''): array
    {
        return [
            "{$prefix}frame_size.*" => 'Bitte eine Rahmengröße von 30 bis 70 cm eingeben, ohne Komma.',
        ];
    }
}
