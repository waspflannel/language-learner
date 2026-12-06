<?php

namespace App\Http\Requests\Api;

use App\Enums\Rating;
use App\Services\Script\LetterChart;
use App\Services\Script\ScriptRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One letter-quiz answer, rated like a card (the app may map right/wrong to Good/Again).
 */
class LetterAnswerRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(ScriptRegistry $scripts, LetterChart $letters): array
    {
        $language = is_string($this->input('language')) ? $this->input('language') : '';
        $hasScript = $language !== '' && $scripts->forLanguage($language) !== null;

        return [
            'language' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) use ($hasScript) {
                if (! $hasScript) {
                    $fail('This language has no letter quiz.');
                }
            }],
            'item_key' => ['required', 'string', Rule::in($hasScript ? $letters->letterKeys($language) : [])],
            'rating' => ['required', Rule::enum(Rating::class)],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            // Read by ReplayIdempotentRequest; one per answer, reused only when retrying that answer.
            'idempotency_key' => ['required', 'string', 'max:100'],
        ];
    }
}
