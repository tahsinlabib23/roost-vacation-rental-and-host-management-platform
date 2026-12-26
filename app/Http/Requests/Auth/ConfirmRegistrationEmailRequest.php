<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmRegistrationEmailRequest extends FormRequest
{
    protected $redirectRoute = 'register';

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'email_verification_code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'email' => ['prohibited'],
            'verification_id' => ['prohibited'],
        ];
    }
}
