<?php

namespace App\Http\Requests\Promotions;

use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ApplyPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'guest';
    }

    protected function prepareForValidation(): void
    {
        $code = trim((string) $this->input('coupon_code'));
        $propertyId = $this->input('property_id');

        if (blank($propertyId)) {
            $propertyId = $this->resolveSelectedPropertyId(
                trim((string) $this->input('property_search')),
            );
        }

        $this->merge([
            'property_id' => $propertyId,
            'coupon_code' => $code === '' ? null : Str::upper($code),
        ]);
    }

    private function resolveSelectedPropertyId(string $label): ?int
    {
        if ($label === '') {
            return null;
        }

        $matches = Property::query()
            ->where('status', 'published')
            ->get(['id', 'title', 'location'])
            ->filter(fn (Property $property): bool => Str::lower(
                $property->title.' — '.$property->location,
            ) === Str::lower($label));

        return $matches->count() === 1
            ? (int) $matches->first()->id
            : null;
    }

    public function rules(): array
    {
        return [
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->where(fn ($query) => $query->where('status', 'published')),
            ],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'coupon_code' => ['nullable', 'string', 'max:64', 'regex:/\A[A-Z0-9_-]+\z/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['check_in', 'check_out'])) {
                return;
            }

            $checkIn = CarbonImmutable::parse($this->input('check_in'));
            $checkOut = CarbonImmutable::parse($this->input('check_out'));
            $maxNights = config('booking.max_nights');

            if ($checkIn->diffInDays($checkOut) > $maxNights) {
                $validator->errors()->add('check_out', "Choose a stay of {$maxNights} nights or fewer.");
            }
        });
    }

    public function messages(): array
    {
        return [
            'property_id.required' => 'Choose a published property from the search suggestions.',
            'property_id.exists' => 'The selected property is not available for price preview.',
        ];
    }
}
