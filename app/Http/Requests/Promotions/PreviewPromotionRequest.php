<?php

namespace App\Http\Requests\Promotions;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PreviewPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'host';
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
                Rule::exists('properties', 'id')->where(
                    fn ($query) => $query->where('host_id', $this->user()?->getAuthIdentifier())
                ),
            ],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'base_subtotal' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'coupon_code' => ['nullable', 'string', 'max:64', 'regex:/\A[A-Z0-9_-]+\z/'],
        ];
    }
}
