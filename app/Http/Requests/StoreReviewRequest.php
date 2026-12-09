<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('accessBooking', [Review::class, $this->route('booking')]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['host_review', 'property_review', 'guest_review'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        $guest = $this->user()->role === 'guest';
        $rules = [];
        foreach (['host', 'property', 'guest'] as $target) {
            $required = $guest ? $target !== 'guest' : $target === 'guest';
            $rules[$target.'_rating'] = $required ? ['required', 'integer', 'between:1,5'] : ['prohibited'];
            $rules[$target.'_review'] = $required ? ['required', 'string', 'max:500'] : ['prohibited'];
        }

        return $rules;
    }
}
