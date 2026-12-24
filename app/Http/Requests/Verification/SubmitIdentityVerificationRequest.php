<?php

namespace App\Http\Requests\Verification;

use App\Models\IdentityVerification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitIdentityVerificationRequest extends FormRequest
{
    protected $redirectRoute = 'verification.identity.show';

    public function authorize(): bool
    {
        return $this->user()?->can('create', IdentityVerification::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('legal_name'))) {
            $this->merge(['legal_name' => trim($this->input('legal_name'))]);
        }
    }

    public function rules(): array
    {
        $image = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=10000,max_height=10000'];

        return [
            'legal_name' => ['required', 'string', 'max:120'],
            'document_type' => ['required', Rule::in(array_keys(IdentityVerification::DOCUMENT_TYPES))],
            'document_front' => ['required', ...$image],
            'document_back' => ['required_if:document_type,national_id', 'prohibited_if:document_type,passport', 'nullable', ...$image],
            'user_id' => ['prohibited'],
            'status' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
            'submitted_at' => ['prohibited'],
            'rejection_reason' => ['prohibited'],
            'document_front_path' => ['prohibited'],
            'document_back_path' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return ['document_front' => 'front image or passport photo page', 'document_back' => 'National ID back image'];
    }

    public function messages(): array
    {
        return [
            'document_front.max' => 'Each document image must be no larger than 5 MB.',
            'document_back.max' => 'Each document image must be no larger than 5 MB.',
            'document_back.required_if' => 'Upload the back of your National ID as well as the front.',
            'document_front.uploaded' => 'The image could not be uploaded. Choose a JPG, PNG, or WEBP file up to 5 MB.',
            'document_back.uploaded' => 'The back image could not be uploaded. Choose a JPG, PNG, or WEBP file up to 5 MB.',
        ];
    }
}
