<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\RateLimiter;

/**
 * The one shared secret (APP_ACCESS_KEY) that stands in for a login now that the app runs online.
 * The API sends it as a bearer token; a browser enters it once on /access and keeps a cookie.
 */
class AccessKey
{
    public const COOKIE = 'app_access';

    /** A year: the browser is remembered until "Forget this browser" or a key change. */
    public const COOKIE_MINUTES = 60 * 24 * 365;

    /**
     * Wrong guesses allowed per minute across everyone. Global, not per IP, because a spoofed
     * X-Forwarded-For would hand an attacker a fresh per-IP budget on every request.
     */
    private const FAILURE_LIMIT = 30;

    private const FAILURE_LIMITER = 'access-key-failures';

    /**
     * Local dev runs without a key, as before. Production without a key locks everything
     * rather than leaving the API open.
     */
    public function isRequired(): bool
    {
        return $this->key() !== '' || app()->isProduction();
    }

    public function matches(mixed $candidate): bool
    {
        return $this->key() !== '' && is_string($candidate) && hash_equals($this->key(), $candidate);
    }

    /**
     * Like matches(), but counts a wrong guess toward the global failure limit.
     */
    public function attempt(mixed $candidate): bool
    {
        if ($this->matches($candidate)) {
            return true;
        }

        RateLimiter::hit(self::FAILURE_LIMITER);

        return false;
    }

    /**
     * ponytail: one global bucket, so a guesser also locks out the real user for a minute; fine for one user, add per-device keys if that bites.
     */
    public function tooManyFailures(): bool
    {
        return RateLimiter::tooManyAttempts(self::FAILURE_LIMITER, self::FAILURE_LIMIT);
    }

    /**
     * The cookie holds a hash, not the key itself, and goes stale as soon as the key changes.
     */
    public function cookieValue(): string
    {
        return hash_hmac('sha256', 'browser-access', $this->key());
    }

    public function cookieMatches(mixed $value): bool
    {
        return $this->key() !== '' && is_string($value) && hash_equals($this->cookieValue(), $value);
    }

    private function key(): string
    {
        return (string) config('app.access_key');
    }
}
