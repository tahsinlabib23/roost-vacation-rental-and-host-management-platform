<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePropertyCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateCalendar', $this->route('property')) ?? false;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'availability' => ['nullable', Rule::in(['available', 'blocked'])],
            'nightly_rate' => ['nullable', 'numeric', 'min:0.01', 'max:99999999.99'],
            'clear_nightly_rate' => ['sometimes', 'boolean'],
            'block_reason' => ['nullable', 'string', 'max:180'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                !$this->filled('availability')
                && !$this->filled('nightly_rate')
                && !$this->boolean('clear_nightly_rate')
            ) {
                $validator->errors()->add('availability', 'Choose an availability change or a nightly price action.');
            }

            if ($validator->errors()->has('start_date') || $validator->errors()->has('end_date')) {
                return;
            }

            $start = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('start_date'));
            $end = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('end_date'));

            if ($start && $end && $start->diffInDays($end) > 365) {
                $validator->errors()->add('end_date', 'Choose a date range of no more than 366 days.');
            }
        });
    }
}
