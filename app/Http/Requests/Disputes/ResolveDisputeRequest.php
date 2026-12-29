<?php

namespace App\Http\Requests\Disputes;

use App\Models\Dispute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $dispute = $this->route('dispute');

        return $dispute && ($this->user()?->can('mediate', $dispute) ?? false);
    }

    public function rules(): array
    {
        return [
            'outcome_status' => ['required', 'string', Rule::in(Dispute::RESOLVED_STATUSES)],
            'approved_amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'resolution_summary' => ['required', 'string', 'min:10', 'max:3000'],
            'sync_deposit' => ['sometimes', 'boolean'],
        ];
    }
}
