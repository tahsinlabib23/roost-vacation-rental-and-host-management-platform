<?php

namespace App\Http\Requests\SecurityDeposits;

use Illuminate\Foundation\Http\FormRequest;

class ResolveSecurityDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'approved_capture_amount' => ['required', 'numeric', 'min:0'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:1500'],
        ];
    }
}
