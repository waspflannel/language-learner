<?php

namespace App\Http\Requests;

use App\Enums\PartOfSpeech;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or replace a card (website form and API).
 */
class CardRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // The API's PATCH may send only the fields it changes.
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'word' => [$required, 'string', 'max:255'],
            'romanized' => ['nullable', 'string', 'max:255'],
            'translation' => [$required, 'string', 'max:255'],
            'part_of_speech' => ['nullable', Rule::enum(PartOfSpeech::class)],
        ];
    }
}
