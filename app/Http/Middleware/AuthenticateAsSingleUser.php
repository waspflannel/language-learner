<?php

namespace App\Http\Middleware;

use App\Services\Auth\SingleUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A single-user app on purpose: there is no login page, and every browser
 * request is signed in as the one user in the database (or a default user
 * created on first visit). OAuth for the MCP connector still works because the
 * consent screen needs a signed-in user, which this provides.
 *
 * It runs behind RequireAccessKey: only a browser that entered APP_ACCESS_KEY
 * on /access gets this far, so the access key is the login wall.
 */
class AuthenticateAsSingleUser
{
    public function __construct(private SingleUser $singleUser) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            Auth::guard('web')->login($this->singleUser->user());
        }

        return $next($request);
    }
}
