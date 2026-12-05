<?php

namespace App\Http\Middleware;

use App\Services\Sync\SyncConfig;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards origin's /api/v1 with the one shared SYNC_API_KEY (Authorization: Bearer). There are no accounts: a
 * valid key acts as the app's single user. Constant-time compare so the key can't be guessed byte by byte.
 */
class VerifySyncApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        abort_unless(
            SyncConfig::isOrigin() && is_string($token) && hash_equals((string) config('services.sync.api_key'), $token),
            401,
            'Invalid sync API key.',
        );

        return $next($request);
    }
}
