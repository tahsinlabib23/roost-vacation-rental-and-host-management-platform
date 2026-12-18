<?php

namespace App\Http\Requests;

class UpdateCleanerRequest extends StoreCleanerRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('cleaner')) ?? false;
    }

    /** Every field is optional here, so the activate button can send only is_active. */
    public function rules(): array
    {
        return array_map(
            fn (array $rules): array => ['sometimes', ...$rules],
            [...parent::rules(), 'is_active' => ['required', 'boolean']],
        );
    }
}
