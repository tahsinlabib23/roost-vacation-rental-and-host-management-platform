<?php

namespace App\Http\Requests\Promotions;

use App\Models\Promotion;
use App\Services\SeasonPeriodResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class PromotionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $applicationMethod = Str::lower(trim((string) $this->input('application_method')));
        $automatic = $applicationMethod === Promotion::METHOD_AUTOMATIC;
        $code = trim((string) $this->input('code'));
        $season = Str::lower(trim((string) $this->input('season')));
        $promotionType = $automatic
            ? Promotion::TYPE_SEASONAL
            : Str::lower(trim((string) $this->input('promotion_type')));

        $prepared = [
            'name' => trim((string) $this->input('name')),
            'promotion_type' => $promotionType,
            'application_method' => $applicationMethod,
            'discount_type' => Str::lower(trim((string) $this->input('discount_type'))),
            'status' => Str::lower(trim((string) $this->input('status'))),
            'code' => $automatic ? null : ($code === '' ? null : Str::upper($code)),
            'season' => $automatic ? ($season === '' ? null : $season) : null,
            'minimum_advance_days' => $promotionType === Promotion::TYPE_EARLY_BIRD
                ? $this->input('minimum_advance_days')
                : null,
        ];

        if ($automatic && array_key_exists($season, config('promotion_seasons', []))) {
            $period = app(SeasonPeriodResolver::class)->resolve($season);
            $prepared['starts_at'] = $period['starts_at']->toDateTimeString();
            $prepared['ends_at'] = $period['ends_at']->toDateTimeString();
        }

        $this->merge($prepared);
    }

    public function rules(): array
    {
        $promotion = $this->promotionForValidation();
        $uniqueCode = Rule::unique('promotions', 'code');

        if ($promotion !== null) {
            $uniqueCode->ignore($promotion->getKey());
        }

        return [
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->where(
                    fn ($query) => $query->where('host_id', $this->user()?->getAuthIdentifier())
                ),
            ],
            'name' => ['required', 'string', 'max:160'],
            'promotion_type' => [
                'required',
                Rule::in(
                    $this->input('application_method') === Promotion::METHOD_AUTOMATIC
                        ? [Promotion::TYPE_SEASONAL]
                        : Promotion::COUPON_TYPES
                ),
            ],
            'application_method' => ['required', Rule::in(Promotion::APPLICATION_METHODS)],
            'season' => [
                Rule::requiredIf(fn () => $this->input('application_method') === Promotion::METHOD_AUTOMATIC),
                Rule::prohibitedIf(fn () => $this->input('application_method') !== Promotion::METHOD_AUTOMATIC),
                'nullable',
                Rule::in(array_keys(config('promotion_seasons', []))),
            ],
            'code' => [
                Rule::requiredIf(fn () => $this->input('application_method') === Promotion::METHOD_CODE),
                Rule::prohibitedIf(fn () => $this->input('application_method') === Promotion::METHOD_AUTOMATIC),
                'nullable',
                'string',
                'max:64',
                'regex:/\A[A-Z0-9_-]+\z/',
                $uniqueCode,
            ],
            'discount_type' => ['required', Rule::in(Promotion::DISCOUNT_TYPES)],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'minimum_nights' => ['required', 'integer', 'min:1', 'max:365'],
            'minimum_subtotal' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'minimum_advance_days' => [
                Rule::requiredIf(fn () => $this->input('promotion_type') === Promotion::TYPE_EARLY_BIRD),
                Rule::prohibitedIf(fn () => $this->input('promotion_type') !== Promotion::TYPE_EARLY_BIRD),
                'nullable',
                'integer',
                'min:1',
                'max:730',
            ],
            'starts_at' => [
                Rule::requiredIf(fn () => $this->input('promotion_type') === Promotion::TYPE_SEASONAL),
                'nullable',
                'date',
            ],
            'ends_at' => [
                Rule::requiredIf(fn () => $this->input('promotion_type') === Promotion::TYPE_SEASONAL),
                'nullable',
                'date',
                'after:starts_at',
            ],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_guest_limit' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'status' => ['required', Rule::in(Promotion::STATUSES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                $this->input('discount_type') === Promotion::DISCOUNT_PERCENTAGE
                && is_numeric($this->input('discount_value'))
                && (float) $this->input('discount_value') > 100
            ) {
                $validator->errors()->add('discount_value', 'A percentage discount cannot be greater than 100.');
            }

            $minimumNights = (int) $this->input('minimum_nights');

            if ($this->input('promotion_type') === Promotion::TYPE_WEEKLY && $minimumNights < 7) {
                $validator->errors()->add('minimum_nights', 'A weekly discount requires at least 7 nights.');
            }

            if ($this->input('promotion_type') === Promotion::TYPE_MONTHLY && $minimumNights < 28) {
                $validator->errors()->add('minimum_nights', 'A monthly discount requires at least 28 nights.');
            }

            if ($this->filled('starts_at') xor $this->filled('ends_at')) {
                $validator->errors()->add('ends_at', 'Start and end dates must be provided together.');
            }

            if (
                is_numeric($this->input('usage_limit'))
                && is_numeric($this->input('per_guest_limit'))
                && (int) $this->input('per_guest_limit') > (int) $this->input('usage_limit')
            ) {
                $validator->errors()->add(
                    'per_guest_limit',
                    'The per-guest limit cannot be greater than the total usage limit.'
                );
            }
        });
    }

    protected function promotionForValidation(): ?Promotion
    {
        return null;
    }
}
