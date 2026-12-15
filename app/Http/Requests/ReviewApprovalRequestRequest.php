<?php

namespace App\Http\Requests;

use App\Models\ApprovalRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReviewApprovalRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', ApprovalRequest::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'approved' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
