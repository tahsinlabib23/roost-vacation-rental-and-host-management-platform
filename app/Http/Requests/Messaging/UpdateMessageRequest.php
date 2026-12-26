<?php

namespace App\Http\Requests\Messaging;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $message = $this->route('message');

        return $message !== null && Gate::allows('update', $message);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => is_string($this->body) ? trim($this->body) : $this->body]);
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:2000'],
            'sender_id' => ['prohibited'],
            'conversation_id' => ['prohibited'],
            'client_message_id' => ['prohibited'],
            'read_at' => ['prohibited'],
            'edited_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }
}
