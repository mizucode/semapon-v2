<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountLogin;
use App\Services\EmailChallenge;
use App\Services\GoogleOAuth;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GoogleAuthController extends Controller
{
    public function redirect(GoogleOAuth $google): RedirectResponse
    {
        return $google->start();
    }

    public function link(Request $request, GoogleOAuth $google): RedirectResponse
    {
        if ($request->user()->google_id || validator($request->only('password'), [
            'password' => ['required', 'string', 'max:1024', 'current_password'],
        ])->fails()) {
            return $this->message('Periksa kata sandi atau koneksi Google Anda.');
        }

        return $google->start();
    }

    public function callback(Request $request, GoogleOAuth $google, EmailChallenge $challenge, AccountLogin $login): RedirectResponse
    {
        $identity = $google->identity($request);
        if (! $identity) {
            return $this->message('Verifikasi Google gagal atau dibatalkan. Silakan coba lagi.');
        }

        if ($request->user()) {
            return $this->connect($request->user(), $identity['email'], $identity['id']);
        }

        $challenge->cancel();
        $user = User::where('google_id', $identity['id'])->first();
        if (! $user) {
            if (User::where('email', $identity['email'])->exists()) {
                return $this->message('Masuk dengan kata sandi, lalu hubungkan Google di Pengaturan Profil & Keamanan.');
            }

            $ip = $request->ip();
            if (RateLimiter::hit('register-short:'.$ip, 900) > 3 || RateLimiter::hit('register-day:'.$ip, 86400) > 10) {
                return $this->message('Pendaftaran dibatasi. Silakan coba lagi nanti.');
            }

            $user = (new User)->forceFill([
                'name' => $identity['name'],
                'email' => $identity['email'],
                'google_id' => $identity['id'],
                'password' => Str::random(64),
                'needs_password_setup' => true,
                'status' => $identity['hosted'] ? 'active' : 'pending_email',
                'email_verified_at' => $identity['hosted'] ? now() : null,
            ]);
            try {
                $user->save();
            } catch (UniqueConstraintViolationException) {
                return $this->message('Akun sudah terdaftar. Silakan masuk kembali.');
            }

            event(new Registered($user));
            if ($identity['hosted']) {
                event(new Verified($user));
                $login->signIn($user);
                session()->forget('url.intended');

                return redirect()->route('stores.create');
            }
        }

        if ($user->google_id !== $identity['id'] || strtolower($user->email) !== $identity['email']
            || ! in_array($user->status, ['active', 'pending_email'], true)) {
            return $this->message('Akun ini tidak dapat masuk melalui Google.');
        }

        if ($user->status === 'pending_email' || $user->isSuperAdmin()) {
            try {
                $challenge->send($user, passwordConfirmed: false);
            } catch (ValidationException $exception) {
                return $this->message($exception->getMessage());
            }

            return redirect()->route('verification.notice');
        }

        return redirect()->intended($login->signIn($user));
    }

    private function connect(User $user, string $email, string $id): RedirectResponse
    {
        if ($user->status !== 'active' || strtolower($user->email) !== $email) {
            return $this->message('Pilih akun Google dengan email yang sama dengan profil Anda.');
        }

        try {
            $linked = User::whereKey($user->id)->where('email', $user->email)->whereNull('google_id')
                ->where('status', 'active')->update(['google_id' => $id]);
        } catch (UniqueConstraintViolationException) {
            $linked = false;
        }

        return $this->message($linked ? 'Akun Google berhasil dihubungkan.' : 'Akun Google sudah terhubung.');
    }

    private function message(string $message): RedirectResponse
    {
        if ($user = auth()->user()) {
            return redirect()->route($user->isSuperAdmin() ? 'superadmin.profile' : 'profile')->with('google_status', $message);
        }

        return redirect()->route('login')->with('status', $message);
    }
}
