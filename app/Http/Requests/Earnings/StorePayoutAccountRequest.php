<?php

namespace App\Http\Requests\Earnings;

use App\Models\PayoutAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayoutAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'host';
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::in(array_keys(PayoutAccount::METHODS))],
            'account_label' => ['required', 'string', 'max:120'],
            'account_identifier' => ['required', 'string', 'min:4', 'max:64'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
