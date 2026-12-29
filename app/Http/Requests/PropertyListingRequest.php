<?php

namespace App\Http\Requests;

use App\Models\AmenityCategory;
use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyListingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['title', 'description', 'location'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof Property
            ? ($this->user()?->can('update', $property) ?? false)
            : ($this->user()?->can('create', Property::class) ?? false);
    }

    public function rules(): array
    {
        $publishing = $this->isPublishing();
        $property = $this->route('property');
        $propertyId = $property instanceof Property ? $property->id : 0;
        $activeCategoryIds = AmenityCategory::query()->active()->pluck('id');

        return [
            'intent' => ['required', Rule::in($property instanceof Property ? ['save', 'draft', 'publish'] : ['draft', 'publish'])],
            'title' => ['required', 'string', 'max:160'],
            'description' => [Rule::requiredIf($publishing), 'nullable', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:180'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'nightly_rate' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'guest_capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'minimum_nights' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.config('booking.max_nights', 60)],
            'instant_book' => ['sometimes', 'boolean'],
            'cancellation_policy' => ['sometimes', 'required', Rule::in(array_keys(config('cancellation.policies')))],
            'rooms' => [Rule::requiredIf($publishing), 'nullable', 'array', ...($publishing ? ['min:1', 'max:20'] : ['max:20'])],
            'rooms.*.name' => [Rule::requiredIf($publishing), 'nullable', 'string', 'max:120'],
            'rooms.*.room_type' => [Rule::requiredIf($publishing), 'nullable', Rule::in(array_keys(config('property_setup.room_types')))],
            'rooms.*.beds' => [Rule::requiredIf($publishing), 'nullable', 'array', ...($publishing ? ['min:1', 'max:10'] : ['max:10'])],
            'rooms.*.beds.*.bed_type' => [Rule::requiredIf($publishing), 'nullable', Rule::in(array_keys(config('property_setup.bed_types')))],
            'rooms.*.beds.*.quantity' => [Rule::requiredIf($publishing), 'nullable', 'integer', 'min:1', 'max:20'],
            'amenities' => ['nullable', 'array', 'max:200'],
            'amenities.*' => [
                'integer',
                'distinct',
                Rule::exists('amenities', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->whereIn('category_id', $activeCategoryIds)),
            ],
            'photos' => ['nullable', 'array', 'max:'.config('property_setup.max_photos')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('property_setup.max_photo_kilobytes')],
            'photo_alt_texts' => ['nullable', 'array'],
            'photo_alt_texts.*' => ['nullable', 'string', 'max:180'],
            'remove_photos' => ['nullable', 'array', 'max:'.config('property_setup.max_photos')],
            'remove_photos.*' => [
                'integer',
                'distinct',
                Rule::exists('property_photos', 'id')->where('property_id', $propertyId),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $property = $this->route('property');
            $existingPhotos = $property instanceof Property ? $property->photos()->count() : 0;
            $removeIds = collect($this->input('remove_photos', []))->filter(fn ($id) => is_numeric($id));
            $removedPhotos = $property instanceof Property
                ? $property->photos()->whereIn('id', $removeIds)->count()
                : 0;
            $newPhotos = count($this->file('photos', []));
            $legacyCover = $property instanceof Property
                && $existingPhotos === 0
                && filled($property->cover_image_url)
                ? 1
                : 0;
            $remainingPhotos = $existingPhotos - $removedPhotos + $newPhotos + $legacyCover;

            if ($remainingPhotos > (int) config('property_setup.max_photos')) {
                $validator->errors()->add(
                    'photos',
                    'A property gallery can contain no more than '.config('property_setup.max_photos').' photos.'
                );
            }

            if (! $this->isPublishing()) {
                return;
            }

            if ($remainingPhotos < 1) {
                $validator->errors()->add('photos', 'Add at least one photo before publishing this listing.');
            }

            foreach ((array) $this->input('rooms', []) as $roomIndex => $room) {
                if (! is_array($room) || count($room['beds'] ?? []) < 1) {
                    $validator->errors()->add("rooms.$roomIndex.beds", 'Add at least one bed to each room.');
                }
            }
        });
    }

    private function isPublishing(): bool
    {
        if ($this->input('intent') === 'publish') {
            return true;
        }

        $property = $this->route('property');

        return $this->input('intent') === 'save'
            && $property instanceof Property
            && $property->status === 'published';
    }
}
