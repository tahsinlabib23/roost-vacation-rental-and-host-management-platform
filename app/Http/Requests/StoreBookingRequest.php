<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Validates a stay for both the live price breakdown and the final booking.
 * Availability, capacity and coupon rules are checked in BookingService.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Booking::class, $this->route('property')]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('coupon_code'))) {
            $code = Str::upper(trim($this->input('coupon_code')));
            $this->merge(['coupon_code' => $code === '' ? null : $code]);
        }

        if (is_string($this->input('guest_message'))) {
            $message = trim($this->input('guest_message'));
            $this->merge(['guest_message' => $message === '' ? null : $message]);
        }
    }

    public function rules(): array
    {
        return [
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:64', 'regex:/\A[A-Z0-9_-]+\z/'],
            'guest_message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'check_in.after_or_equal' => 'Choose a check-in date from today onwards.',
            'check_out.after' => 'Check-out must be after check-in.',
            'coupon_code.regex' => 'Coupon codes use only letters, numbers, dashes and underscores.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['check_in', 'check_out'])) {
                return;
            }

            $nights = CarbonImmutable::parse($this->input('check_in'))
                ->diffInDays(CarbonImmutable::parse($this->input('check_out')));

            if ($nights > config('booking.max_nights')) {
                $validator->errors()->add(
                    'check_out',
                    'Choose a stay of '.config('booking.max_nights').' nights or fewer.',
                );
            }
        });
    }
}
