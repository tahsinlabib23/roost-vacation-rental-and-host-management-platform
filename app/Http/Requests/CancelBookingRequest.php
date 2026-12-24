<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cancel', $this->route('booking')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $reason = trim($this->input('reason'));
            $this->merge(['reason' => $reason === '' ? null : $reason]);
        }
    }

    public function rules(): array
    {
        return [
            'confirm_cancellation' => ['required', 'accepted'],
            'quote_reference' => ['required', 'uuid'],
            'reason' => ['nullable', 'string', 'max:500'],
            'refund_amount' => ['prohibited'],
            'refund_percentage' => ['prohibited'],
            'original_amount' => ['prohibited'],
            'retained_amount' => ['prohibited'],
            'policy_snapshot' => ['prohibited'],
            'cancelled_by' => ['prohibited'],
            'cancelled_at' => ['prohibited'],
        ];
    }
}
