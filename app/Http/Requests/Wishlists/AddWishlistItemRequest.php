<?php

namespace App\Http\Requests\Wishlists;

use Illuminate\Foundation\Http\FormRequest;

class AddWishlistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'note' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'integer', 'between:1,3'],
        ];
    }
}
