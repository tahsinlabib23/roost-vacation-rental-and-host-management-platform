<?php

namespace App\Http\Requests\Messaging;

use Illuminate\Foundation\Http\FormRequest;

class SearchHostsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'guest';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'host_email' => is_string($this->host_email) ? mb_strtolower(trim($this->host_email)) : $this->host_email,
        ]);
    }

    public function rules(): array
    {
        return [
            'host_email' => ['required', 'string', 'email', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['prohibited'],
        ];
    }
}
