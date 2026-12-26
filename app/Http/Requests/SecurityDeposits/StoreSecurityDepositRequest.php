<?php

namespace App\Http\Requests\SecurityDeposits;

use Illuminate\Foundation\Http\FormRequest;

class StoreSecurityDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'hold_amount' => ['required', 'numeric', 'min:100', 'max:500000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
