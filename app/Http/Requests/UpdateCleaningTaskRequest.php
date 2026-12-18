<?php

namespace App\Http\Requests;

use App\Models\CleaningTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Each control on the schedule sends only the fields it changes. */
class UpdateCleaningTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('cleaningTask')) ?? false;
    }

    public function rules(): array
    {
        $task = $this->route('cleaningTask');

        return [
            // Active crew members, or whoever already has this cleaning.
            'cleaner_id' => ['sometimes', 'nullable', 'integer', Rule::exists('cleaners', 'id')
                ->where('host_id', $this->user()->id)
                ->where(fn ($query) => $query->where(fn ($query) => $query
                    ->where('is_active', true)->orWhere('id', $task->cleaner_id)))],
            'status' => ['sometimes', 'required', Rule::in([CleaningTask::STATUS_IN_PROGRESS, CleaningTask::STATUS_COMPLETED])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            // Leaving both times empty goes back to the automatic window.
            'window_start' => ['sometimes', 'nullable', 'required_with:window_end', 'date_format:H:i'],
            'window_end' => ['sometimes', 'nullable', 'required_with:window_start', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'cleaner_id.exists' => 'Choose an active cleaner from your crew.',
            'window_start.required_with' => 'Enter both times, or leave both empty.',
            'window_end.required_with' => 'Enter both times, or leave both empty.',
        ];
    }
}
