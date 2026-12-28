<?php

namespace App\Http\Requests\Verification;

use App\Models\IdentityVerification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewIdentityVerificationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('rejection_reason'))) {
            $this->merge(['rejection_reason' => trim($this->input('rejection_reason'))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('review', $this->route('identityVerification')) ?? false;
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.identity.show', $this->route('identityVerification'));
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([IdentityVerification::STATUS_APPROVED, IdentityVerification::STATUS_REJECTED])],
            'confirm_review' => ['required', 'accepted'],
            'rejection_reason' => ['exclude_unless:decision,rejected', 'required', 'string', 'max:1000'],
            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
            'document_front_path' => ['prohibited'],
            'document_back_path' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm_review.accepted' => 'Confirm that you reviewed the applicant details and documents.',
            'rejection_reason.required' => 'Explain what the user needs to fix before resubmitting.',
        ];
    }
}
