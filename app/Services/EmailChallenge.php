<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AccessCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailChallenge
{
    public function send(User $user, bool $passwordConfirmed = true, bool $registration = false): void
    {
        $this->issue($user, $user->email, $passwordConfirmed, $registration, now()->addMinutes(10)->timestamp);
    }

    private function issue(User $user, string $email, bool $passwordConfirmed, bool $registration, int $resendUntil): void
    {
        if (RateLimiter::tooManyAttempts('code-check:'.$user->id, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Tunggu sebelum masuk kembali.']);
        }

        if (RateLimiter::hit('code-send:'.$user->id, 60) > 1
            || RateLimiter::hit('code-hour:'.$user->id, 3600) > 6) {
            throw ValidationException::withMessages(['email' => 'Permintaan kode dibatasi. Tunggu sebelum mencoba lagi.']);
        }

        $code = (string) random_int(100000, 999999);
        $key = 'access:'.Str::random(48);
        try {
            if ($email === $user->email) {
                $user->notify(new AccessCode($code));
            } else {
                Notification::route('mail', $email)->notify(new AccessCode($code));
            }
        } catch (TransportExceptionInterface) {
            Log::error('Access code delivery failed.', ['user_id' => $user->id]);
            throw ValidationException::withMessages(['email' => 'Kode gagal terkirim. Coba lagi setelah satu menit.']);
        }

        $this->cancel();
        session()->migrate(true);
        Cache::put($key, [
            'id' => $user->id,
            'email' => $email,
            'account' => $this->digest($user, $key),
            'digest' => $this->digest($user, $key.$code),
            'expires' => now()->addMinutes(5)->timestamp,
            'resend_until' => $resendUntil,
            'registration' => $registration,
            'password_confirmed' => $passwordConfirmed,
        ], 900);
        session()->put('access_challenge', $key);
    }

    /** @return array{email: string, expires: int, cooldown: int, editable: bool, resend: int, version: string}|null */
    public function details(): ?array
    {
        $key = session('access_challenge');
        $data = $key ? Cache::get($key) : null;
        if (! $data || ($data['resend_until'] <= now()->timestamp && $data['expires'] <= now()->timestamp)) {
            return null;
        }

        [$local, $domain] = explode('@', $data['email'], 2);

        return [
            'email' => Str::substr($local, 0, Str::length($local) > 2 ? 2 : 1).'***@'.$domain,
            'expires' => max(0, $data['expires'] - now()->timestamp),
            'cooldown' => RateLimiter::availableIn('code-send:'.$data['id']),
            'editable' => $data['registration'],
            'resend' => max(0, $data['resend_until'] - now()->timestamp),
            'version' => hash('sha256', $key),
        ];
    }

    public function cancel(): void
    {
        if ($key = session()->pull('access_challenge')) {
            Cache::forget($key);
        }
    }

    /** @return array{0: string, 1: array{id: string, email: string, account: string, digest: string, expires: int, resend_until: int, registration: bool, password_confirmed: bool}, 2: User} */
    private function current(string $version): array
    {
        $key = session('access_challenge');
        $data = $key && hash_equals(hash('sha256', $key), $version) ? Cache::get($key) : null;
        $user = $data ? User::find($data['id']) : null;
        if (! $user || ! hash_equals($data['account'], $this->digest($user, $key))) {
            throw ValidationException::withMessages(['email' => 'Sesi verifikasi berubah. Silakan masuk kembali.']);
        }

        if (RateLimiter::tooManyAttempts('code-check:'.$user->id, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam lima menit.']);
        }

        return [$key, $data, $user];
    }

    public function resend(string $version, ?string $email = null): void
    {
        [, $data, $user] = $this->current($version);
        if ($data['resend_until'] <= now()->timestamp) {
            throw ValidationException::withMessages(['email' => 'Sesi verifikasi berakhir. Silakan masuk kembali.']);
        }

        if ($email !== null) {
            abort_unless($data['registration'] && $user->status === 'pending_email' && ! $user->google_id, 403);
            if (User::where('email', $email)->whereKeyNot($user->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'Alamat email ini tidak dapat digunakan.']);
            }
        }

        $this->issue($user, $email ?? $data['email'], $data['password_confirmed'], $data['registration'], $data['resend_until']);
    }

    /** @return array{0: User, 1: bool, 2: bool} */
    public function verify(string $version, string $code): array
    {
        [$key, $data, $user] = $this->current($version);
        if ($data['expires'] <= now()->timestamp) {
            throw ValidationException::withMessages(['code' => 'Kode kedaluwarsa. Minta kode baru.']);
        }

        $limit = 'code-check:'.$user->id;
        if (RateLimiter::hit($limit, 300) > 5 || ! hash_equals($data['digest'], $this->digest($user, $key.$code))
            || ! Cache::add('consumed:'.$key, true, 900)) {
            if (RateLimiter::attempts($limit) >= 5) {
                $this->cancel();
                throw ValidationException::withMessages(['code' => 'Lima percobaan gagal. Silakan masuk kembali setelah lima menit.']);
            }

            throw ValidationException::withMessages(['code' => 'Kode verifikasi tidak valid.']);
        }

        $this->cancel();
        RateLimiter::clear($limit);
        $pending = $user->status === 'pending_email';
        if ($pending) {
            try {
                $updated = User::whereKey($user->id)->where('status', 'pending_email')
                    ->where('email', $user->email)->where('password', $user->password)
                    ->update(['email' => $data['email'], 'status' => 'active', 'email_verified_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                $updated = false;
            }

            if (! $updated) {
                throw ValidationException::withMessages(['email' => 'Akun berubah. Silakan masuk kembali.']);
            }
            event(new Verified($user->refresh()));
        }

        return [$user, $data['password_confirmed'], $pending];
    }

    private function digest(User $user, string $value): string
    {
        return hash_hmac('sha256', implode('|', [$user->id, $user->email, $user->status, $user->password, $value]), config('app.key'));
    }
}
