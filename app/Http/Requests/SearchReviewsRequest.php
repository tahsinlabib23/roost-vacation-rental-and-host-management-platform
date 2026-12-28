<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchReviewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['guest', 'host'], true);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('q'))) {
            $this->merge(['q' => trim($this->input('q'))]);
        }
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:150'], 'type' => ['nullable', 'string', Rule::in(['all', 'property', 'host', 'guest'])]];
    }
}
