<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AccessCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailChallenge
{
    public function send(User $user): void
    {
        if (RateLimiter::hit('code-send:'.$user->id, 60) > 1
            || RateLimiter::hit('code-hour:'.$user->id, 3600) > 6) {
            throw ValidationException::withMessages(['email' => 'Permintaan kode dibatasi. Tunggu sebelum mencoba lagi.']);
        }

        $code = (string) random_int(100000, 999999);
        $key = 'access:'.Str::random(48);
        try {
            $user->notify(new AccessCode($code));
        } catch (TransportExceptionInterface) {
            Log::error('Access code delivery failed.', ['user_id' => $user->id]);
            throw ValidationException::withMessages(['email' => 'Kode gagal terkirim. Coba masuk lagi setelah satu menit.']);
        }

        $this->cancel();
        // Rotate the session ID but keep the Livewire page's CSRF token until sign-in.
        session()->migrate(true);
        Cache::put($key, [
            'id' => $user->id,
            'digest' => $this->digest($user, $code),
        ], now()->addMinutes(5));
        session()->put('access_challenge', $key);
    }

    public function pending(): bool
    {
        return session()->has('access_challenge') && Cache::has(session('access_challenge'));
    }

    public function cancel(): void
    {
        if ($key = session()->pull('access_challenge')) {
            Cache::forget($key);
        }
    }

    public function verify(string $code): User
    {
        $key = session('access_challenge');
        $challenge = $key ? Cache::get($key) : null;
        $user = $challenge ? User::find($challenge['id']) : null;

        if (! $user || RateLimiter::hit('code-check:'.$user->id, 300) > 5) {
            $this->cancel();
            Log::warning('Access challenge expired or locked.');
            throw ValidationException::withMessages(['email' => 'Kode kedaluwarsa atau diblokir. Silakan masuk kembali.']);
        }

        if (! hash_equals($challenge['digest'], $this->digest($user, $code))
            || ! Cache::add('consumed:'.$key, true, 300)) {
            throw ValidationException::withMessages(['code' => 'Kode verifikasi tidak valid.']);
        }

        $this->cancel();
        RateLimiter::clear('code-check:'.$user->id);

        if ($user->status === 'pending_email') {
            $user->forceFill(['status' => 'active', 'email_verified_at' => now()])->save();
            event(new Verified($user));
        }

        return $user;
    }

    private function digest(User $user, string $code): string
    {
        return hash_hmac('sha256', implode('|', [$user->id, $user->email, $user->status, $user->password, $code]), config('app.key'));
    }
}
