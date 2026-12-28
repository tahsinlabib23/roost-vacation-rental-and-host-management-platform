<?php

namespace App\Http\Requests\SecurityDeposits;

use Illuminate\Foundation\Http\FormRequest;

class DisputeSecurityDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'guest_dispute_note' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }
}
