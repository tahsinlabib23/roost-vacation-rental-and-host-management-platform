<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCheckInGuideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageCheckInGuide', $this->route('property')) ?? false;
    }

    public function rules(): array
    {
        return [
            'check_in_time' => ['required', 'date_format:H:i'],
            // Same-day turnover: one guest's code must end before the next one starts.
            'check_out_time' => ['required', 'date_format:H:i', 'before_or_equal:check_in_time'],
            'arrival_instructions' => ['nullable', 'string', 'max:3000'],
            'wifi_name' => ['nullable', 'required_with:wifi_password', 'string', 'max:64'],
            'wifi_password' => ['nullable', 'string', 'max:128'],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'departure_instructions' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'check_out_time.before_or_equal' => 'Check-out must not be later than check-in, so guests never overlap on changeover days.',
            'wifi_name.required_with' => 'Add the Wi-Fi name that goes with this password.',
        ];
    }
}
