<?php

namespace App\Http\Requests\Auth;

use App\Models\RegistrationEmailVerification;
use App\Services\RegistrationEmailVerificationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;

class CompleteRegistrationRequest extends FormRequest
{
    private RegistrationEmailVerification $proof;

    protected $redirectRoute = 'register.details';

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $service = app(RegistrationEmailVerificationService::class);
        $proof = $service->currentProof($this->session()->get($service::SESSION_KEY));
        if (! $proof) {
            throw new HttpResponseException(redirect()->route('register')->withErrors([
                'email' => 'Verify your email before creating an account.',
            ]));
        }
        $this->proof = $proof;
        $this->merge(['email' => $proof->email]);
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:host,guest'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), function ($attribute, $value, $fail): void {
                if (config('hashing.driver') === 'bcrypt' && is_string($value) && strlen($value) > 72) {
                    $fail('This password is too long. Please use a shorter password.');
                }
            }],
            'email_verified_at' => ['prohibited'],
            'phone_number' => ['prohibited'],
            'phone_verified_at' => ['prohibited'],
            'verification_exempted_at' => ['prohibited'],
            'verification_exemption_reason' => ['prohibited'],
        ];
    }

    public function registrationProof(): RegistrationEmailVerification
    {
        return $this->proof;
    }
}
