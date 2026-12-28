<?php

namespace App\Http\Requests\CoHosts;

use Illuminate\Foundation\Http\FormRequest;

class InviteCoHostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'host';
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'invited_email' => ['required', 'email', 'max:255'],
            'can_manage_listing' => ['sometimes', 'boolean'],
            'can_manage_bookings' => ['sometimes', 'boolean'],
            'can_manage_messages' => ['sometimes', 'boolean'],
            'can_manage_promotions' => ['sometimes', 'boolean'],
            'can_manage_deposits' => ['sometimes', 'boolean'],
            'can_view_earnings' => ['sometimes', 'boolean'],
        ];
    }
}
