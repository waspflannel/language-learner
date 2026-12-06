<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or replace a deck (website form and API).
 */
class DeckRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // The API's PATCH may send only the fields it changes.
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'language' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'new_cards_per_day' => [$required, 'integer', 'min:1', 'max:500'],
        ];
    }
}
