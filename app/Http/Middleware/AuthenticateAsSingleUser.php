<?php

namespace App\Http\Middleware;

use App\Services\Auth\SingleUser;
use App\Services\Sync\SyncConfig;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * This is a local, single-user app on purpose: there is no login page, and
 * every browser request is signed in as the one user in the database (or a
 * default user created on first visit). OAuth for the MCP connector still
 * works because the consent screen needs a signed-in user, which this
 * provides.
 *
 * If this app is ever exposed on the public internet, take this middleware
 * out and put a real login wall back in front. Auto-login is not a substitute
 * for authentication online.
 */
class AuthenticateAsSingleUser
{
    public function __construct(private SingleUser $singleUser) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Origin is internet-facing and API-only, so it must never serve the auto-logged-in web UI.
        abort_if(SyncConfig::isOrigin(), 404);

        if ($request->user() === null) {
            Auth::guard('web')->login($this->singleUser->user());
        }

        return $next($request);
    }
}
