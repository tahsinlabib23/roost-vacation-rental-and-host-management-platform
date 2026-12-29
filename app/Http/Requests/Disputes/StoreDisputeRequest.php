<?php

namespace App\Http\Requests\Disputes;

use App\Models\Dispute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Dispute::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'category' => ['required', 'string', Rule::in(array_keys(Dispute::CATEGORIES))],
            'priority' => ['nullable', 'string', Rule::in(array_keys(Dispute::PRIORITIES))],
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'requested_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }
}
