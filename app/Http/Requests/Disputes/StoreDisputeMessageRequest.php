<?php

namespace App\Http\Requests\Disputes;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisputeMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $dispute = $this->route('dispute');

        return $dispute && ($this->user()?->can('reply', $dispute) ?? false);
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'is_internal' => ['sometimes', 'boolean'],
        ];
    }
}
