<?php

namespace App\Http\Requests\Api;

use App\Models\ChatMessage;
use App\Services\Chat\ChatSessions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatMessageRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...ChatSessions::messageRules(),
            'thread' => ['required', Rule::in([ChatMessage::THREAD_SCENARIO, ChatMessage::THREAD_TUTOR])],
            // Read by ReplayIdempotentRequest so a retried message is not sent (or paid for) twice.
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }
}
