<?php

namespace App\Http\Requests\Earnings;

use Illuminate\Foundation\Http\FormRequest;

class StorePayoutBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'host';
    }

    public function rules(): array
    {
        return [
            'payout_account_id' => ['required', 'integer', 'exists:payout_accounts,id'],
            'amount' => ['required', 'numeric', 'min:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
