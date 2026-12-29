<?php

namespace App\Http\Requests;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPropertiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('browse', Property::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['q', 'area'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $normalized[$field] = $value === '' ? null : $value;
            }
        }

        foreach (['latitude', 'longitude', 'radius_km', 'check_in', 'check_out', 'guests', 'min_price', 'max_price', 'sort'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($this->has('instant_book')) {
            $value = $this->input('instant_book');
            $normalized['instant_book'] = ($value === '' || $value === null || $value === '0' || $value === false) ? null : true;
        }

        if ($this->has('amenities') && is_array($this->input('amenities'))) {
            $normalized['amenities'] = array_values(array_filter(
                $this->input('amenities'),
                fn ($id) => $id !== '' && $id !== null
            ));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        $maxPriceRules = ['nullable', 'numeric', 'min:0', 'max:99999999'];
        if ($this->filled('min_price') && is_numeric($this->input('min_price'))) {
            $maxPriceRules[] = 'gte:min_price';
        }

        return [
            'q' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', Rule::in(array_keys(config('geo.presets', [])))],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'check_in' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'required_with:check_out'],
            'check_out' => ['nullable', 'date_format:Y-m-d', 'after:check_in', 'required_with:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'max_price' => $maxPriceRules,
            'amenities' => ['nullable', 'array', 'max:50'],
            'amenities.*' => ['integer', 'distinct'],
            'instant_book' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['recommended', 'distance', 'price_asc', 'price_desc', 'rating_desc', 'newest'])],
        ];
    }

    public function messages(): array
    {
        return [
            'check_in.after_or_equal' => 'Choose a check-in date from today onwards.',
            'check_in.required_with' => 'Enter a check-in date along with your check-out date.',
            'check_out.after' => 'Check-out must be after check-in.',
            'check_out.required_with' => 'Enter a check-out date along with your check-in date.',
            'max_price.gte' => 'Maximum nightly rate must be greater than or equal to the minimum rate.',
            'latitude.required_with' => 'Provide both latitude and longitude for coordinate search.',
            'longitude.required_with' => 'Provide both latitude and longitude for coordinate search.',
        ];
    }
}
