<?php

namespace App\Http\Requests\Api;

use App\Enums\Rating;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One rating for a word card.
 */
class ReviewRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'card_id' => ['required', 'integer'],
            // The card's reps when it was shown, so a stale answer can't rate it twice.
            'reps' => ['required', 'integer'],
            'rating' => ['required', Rule::enum(Rating::class)],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            // Extra practice after the deck is done: a card that isn't due is rated for no credits instead of rejected.
            'more' => ['boolean'],
            // Learning new cards past today's limit: a new card that isn't due is learned for credits instead of rejected.
            'new' => ['boolean'],
            // Read by ReplayIdempotentRequest; one per answer, reused only when retrying that answer.
            'idempotency_key' => ['required', 'string', 'max:100'],
        ];
    }
}
