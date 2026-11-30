<?php

namespace App\Services\Generation;

use App\Exceptions\GenerationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * One Claude Messages call constrained to a JSON schema (structured outputs).
 *
 * Shared by card sections and reading passages: it owns the API key check,
 * headers, timeout and the user-safe error messages. Callers still check the
 * shape of what comes back, because a schema-valid answer can be empty.
 */
class ClaudeJsonClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    private const TIMEOUT_SECONDS = 180;

    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array{data: array<string, mixed>, model: string}
     *
     * @throws GenerationException with a user-friendly message
     */
    public function complete(string $system, string $prompt, array $schema, string $effort = 'medium'): array
    {
        if (! $this->isConfigured()) {
            throw new GenerationException('Add ANTHROPIC_API_KEY to .env to use AI generation.');
        }

        // PHP's default 30s limit (php artisan serve) would kill the request before the API answers;
        // the small margin lets the HTTP timeout fire first and surface a friendly error.
        set_time_limit(self::TIMEOUT_SECONDS + 15);

        try {
            $response = Http::withHeaders([
                'x-api-key' => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout(self::TIMEOUT_SECONDS)->post(self::ENDPOINT, [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 16000,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'output_config' => [
                    'effort' => $effort,
                    'format' => ['type' => 'json_schema', 'schema' => $schema],
                ],
            ]);
        } catch (ConnectionException) {
            throw new GenerationException('Couldn\'t reach the Anthropic API. Check your connection and try again.');
        }

        if ($response->failed()) {
            throw new GenerationException(match ($response->status()) {
                401, 403 => 'Anthropic rejected the API key. Check ANTHROPIC_API_KEY in .env.',
                429 => 'Anthropic is rate limiting requests. Wait a minute and try again.',
                529 => 'Anthropic is overloaded right now. Try again shortly.',
                default => 'The AI request failed ('.$response->status().': '.($response->json('error.message') ?? 'unknown error').').',
            });
        }

        if ($response->json('stop_reason') === 'refusal') {
            throw new GenerationException('The AI declined to write this.');
        }
        if ($response->json('stop_reason') === 'max_tokens') {
            throw new GenerationException('The AI ran out of room. Try again.');
        }

        $text = $response->collect('content')->firstWhere('type', 'text')['text'] ?? '';
        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new GenerationException('The AI returned something unexpected. Try again.');
        }

        return [
            'data' => $data,
            'model' => $response->json('model') ?? (string) config('services.anthropic.model'),
        ];
    }

    /**
     * Strict object schema: every property required, nothing extra.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
