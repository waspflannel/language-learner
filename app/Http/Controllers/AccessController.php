<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnterAccessKeyRequest;
use App\Services\Auth\AccessKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Inertia\Response;

class AccessController extends Controller
{
    public function show(Request $request, AccessKey $accessKey): Response|RedirectResponse
    {
        if (! $accessKey->isRequired() || $accessKey->cookieMatches($request->cookie(AccessKey::COOKIE))) {
            return redirect('/');
        }

        // A stale or missing cookie must not see the session the single user was signed into.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::render('access');
    }

    public function store(EnterAccessKeyRequest $request, AccessKey $accessKey): RedirectResponse
    {
        $request->session()->regenerate();

        Cookie::queue(Cookie::make(
            AccessKey::COOKIE,
            $accessKey->cookieValue(),
            AccessKey::COOKIE_MINUTES,
            secure: app()->isProduction() || $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        ));

        return redirect()->intended('/');
    }

    /**
     * Forget this browser: drop the cookie and the signed-in session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Cookie::queue(Cookie::forget(AccessKey::COOKIE));

        return redirect()->route('access.show');
    }
}
