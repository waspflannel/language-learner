<?php

namespace App\Http\Middleware;

use App\Services\Auth\AccessKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Web gate: a browser without the remembered access cookie only sees /access.
 */
class RequireAccessKey
{
    public function __construct(private AccessKey $accessKey) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->accessKey->isRequired()
            || $request->routeIs('access.show', 'access.store')
            || $this->accessKey->cookieMatches($request->cookie(AccessKey::COOKIE))) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return redirect()->guest(route('access.show'));
    }
}
