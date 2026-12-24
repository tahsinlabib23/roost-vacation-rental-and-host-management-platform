<?php

namespace App\Http\Requests\Verification;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPhoneVerificationRequest extends FormRequest
{
    protected $redirectRoute = 'verification.phone.show';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user && in_array($user->role, ['guest', 'host'], true)
            && ($user->email_verified_at !== null || $user->hasLegacyVerificationExemption());
    }

    public function rules(): array
    {
        return [
            'challenge_id' => ['required', 'integer', 'min:1'],
            'phone_verification_code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'phone_number' => ['prohibited'],
            'user_id' => ['prohibited'],
            'phone_verified_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['phone_verification_code.regex' => 'Enter the 6-digit code from your SMS.'];
    }
}
