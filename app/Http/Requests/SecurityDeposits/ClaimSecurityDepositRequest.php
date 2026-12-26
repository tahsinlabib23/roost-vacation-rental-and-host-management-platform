<?php

namespace App\Http\Requests\SecurityDeposits;

use Illuminate\Foundation\Http\FormRequest;

class ClaimSecurityDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'claimed_amount' => ['required', 'numeric', 'min:1'],
            'claim_reason' => ['required', 'string', 'min:10', 'max:1000'],
            'claim_evidence_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
