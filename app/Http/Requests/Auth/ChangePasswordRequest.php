<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class ChangePasswordRequest extends FormRequest
{
    /**
     * Only right after logging in with a password that was handed out, so the old one is not asked again.
     */
    public function authorize(): bool
    {
        return $this->user()->must_change_password;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && Hash::check($this->input('password'), $this->user()->password)) {
                    $validator->errors()->add('password', 'Bitte ein anderes Passwort als das bisherige wählen.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Bitte ein neues Passwort eingeben.',
            'password.min' => 'Das Passwort braucht mindestens 8 Zeichen.',
            'password.max' => 'Das Passwort darf höchstens 72 Zeichen lang sein.',
            'password.confirmed' => 'Die beiden Passwörter sind nicht gleich.',
        ];
    }
}
