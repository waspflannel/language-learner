<?php

namespace App\Http\Requests\Api;

use App\Services\Chat\ChatSessions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StartChatRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ChatSessions::startRules();
    }
}
