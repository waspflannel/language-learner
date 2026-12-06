<?php

namespace App\Services\Auth;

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
     * Local dev runs without a key, as before. Production without a key locks everything
     * rather than leaving the API open.
     */
    public function isRequired(): bool
    {
        return $this->key() !== '' || app()->isProduction();
    }

    public function matches(?string $candidate): bool
    {
        return $this->key() !== '' && is_string($candidate) && hash_equals($this->key(), $candidate);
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
