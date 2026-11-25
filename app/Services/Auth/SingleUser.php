<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Resolves the one user this local app runs as.
 *
 * If a user already exists (Jaden's account on his PC, for example), that
 * row is used and never replaced. A default user is created only on a fresh
 * database with no users yet.
 */
class SingleUser
{
    public function user(): User
    {
        $existing = User::query()->orderBy('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        $user = new User;
        $user->forceFill([
            'name' => 'Jaden',
            'email' => 'jaden@localhost',
            'password' => Str::password(32),
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
