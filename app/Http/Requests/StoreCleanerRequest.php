<?php

namespace App\Http\Requests;

use App\Models\Cleaner;
use Illuminate\Foundation\Http\FormRequest;

class StoreCleanerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Cleaner::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', 'regex:/\A\+?[0-9][0-9 ()\-]{5,}\z/'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a phone number using digits, spaces, brackets or dashes.'];
    }
}
