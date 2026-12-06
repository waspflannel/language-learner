<?php

namespace App\Http\Middleware;

use App\Services\Auth\AccessKey;
use App\Services\Auth\SingleUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * API gate: `Authorization: Bearer <APP_ACCESS_KEY>`, then the request runs as the single user.
 * Stateless: nothing is written to a session.
 */
class AuthenticateWithAccessKey
{
    public function __construct(private AccessKey $accessKey, private SingleUser $singleUser) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->accessKey->isRequired() && ! $this->accessKey->matches($request->bearerToken())) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        Auth::setUser($this->singleUser->user());

        return $next($request);
    }
}
