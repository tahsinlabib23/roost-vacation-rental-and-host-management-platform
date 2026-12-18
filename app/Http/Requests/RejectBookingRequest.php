<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reject', $this->route('booking')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('decline_reason'))) {
            $this->merge(['decline_reason' => trim($this->input('decline_reason'))]);
        }
    }

    public function rules(): array
    {
        return ['decline_reason' => ['required', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return ['decline_reason.required' => 'Tell the guest why you are declining.'];
    }
}
