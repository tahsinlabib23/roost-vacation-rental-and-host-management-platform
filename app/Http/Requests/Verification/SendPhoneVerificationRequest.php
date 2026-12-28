<?php

namespace App\Http\Requests\Verification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendPhoneVerificationRequest extends FormRequest
{
    protected $redirectRoute = 'verification.phone.show';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user && in_array($user->role, ['guest', 'host'], true)
            && ($user->email_verified_at !== null || $user->hasLegacyVerificationExemption());
    }

    protected function prepareForValidation(): void
    {
        if (! is_string($this->input('phone_number'))) {
            return;
        }
        $phone = preg_replace('/[\s()\-]/u', '', trim($this->input('phone_number')));
        if (str_starts_with($phone, '00880')) {
            $phone = '+'.substr($phone, 2);
        } elseif (str_starts_with($phone, '880')) {
            $phone = '+'.$phone;
        } elseif (str_starts_with($phone, '01')) {
            $phone = '+88'.$phone;
        }
        $this->merge(['phone_number' => $phone]);
    }

    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'regex:/\A\+8801[3-9][0-9]{8}\z/', Rule::unique('users', 'phone_number')->ignore($this->user()->id)],
            'user_id' => ['prohibited'],
            'phone_verified_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.regex' => 'Enter a valid Bangladesh mobile number, such as 01712345678 or +8801712345678.',
            'phone_number.unique' => 'This phone number is already linked to another account.',
        ];
    }
}
