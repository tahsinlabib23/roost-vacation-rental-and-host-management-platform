<?php

namespace App\Http\Requests\Promotions;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApplyPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'guest';
    }

    protected function prepareForValidation(): void
    {
        $code = trim((string) $this->input('coupon_code'));

        $this->merge([
            'coupon_code' => $code === '' ? null : Str::upper($code),
        ]);
    }

    public function rules(): array
    {
        return [
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->where(fn ($query) => $query->where('status', 'published')),
            ],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'coupon_code' => ['nullable', 'string', 'max:64', 'regex:/\A[A-Z0-9_-]+\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_id.required' => 'Choose a published property from the search suggestions.',
            'property_id.exists' => 'The selected property is not available for price preview.',
        ];
    }
}
