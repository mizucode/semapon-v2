<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AccountLogin
{
    public function signIn(User $user, bool $remember = false, bool $passwordConfirmed = false): string
    {
        abort_unless($user->status === 'active', 403);
        Auth::login($user, $remember);
        session()->regenerate();
        session()->forget(['password_setup_until', 'google_flow', 'auth.password_confirmed_at']);
        if ($user->needs_password_setup && $user->google_id) {
            session()->put('password_setup_until', now()->addMinutes(10)->timestamp);
        }
        if ($passwordConfirmed) {
            session()->put('auth.password_confirmed_at', now()->timestamp);
        }
        $user->forceFill(['last_login_at' => now()])->save();

        return route($user->isSuperAdmin() ? 'superadmin.dashboard' : 'dashboard', absolute: false);
    }
}
