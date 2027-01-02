<?php

namespace App\Livewire\Auth;

use App\Services\AccountLogin;
use App\Services\EmailChallenge;
use App\Services\Turnstile;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('components.layouts.auth', ['title' => 'Masuk ke SEMAPON', 'subtitle' => 'Kelola operasional konter servis HP Anda'])]
class Login extends Component
{
    #[Rule('required|email|max:255')]
    public string $email = '';

    #[Rule('required|string|max:1024')]
    public string $password = '';

    public string $captcha = '';

    public bool $remember = false;

    public function login(Turnstile $turnstile, EmailChallenge $challenge): void
    {
        abort_if(Auth::check(), 403);
        if (RateLimiter::hit('login-requests:'.request()->ip(), 60) > 60) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak permintaan. Coba lagi dalam satu menit.']);
        }

        $this->validate();
        $account = hash('sha256', strtolower(trim($this->email)));
        $ip = request()->ip();
        $limits = [
            'login-pair:'.$account.'|'.$ip => 5,
            'login-account:'.$account => 15,
            'login-ip:'.$ip => 30,
        ];

        foreach ($limits as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                event(new Lockout(request()));
                Log::warning('Login throttled.', ['ip' => $ip, 'account' => $account]);
                $seconds = RateLimiter::availableIn($key);
                throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik."]);
            }
        }

        if ($this->needsCaptcha()) {
            try {
                $turnstile->verify($this->captcha, 'login');
            } finally {
                $this->reset('captcha');
                $this->dispatch('reset-turnstile');
            }
        }

        $credentials = ['email' => $this->email, 'password' => $this->password];
        $valid = Auth::validate($credentials);
        $user = Auth::getLastAttempted();
        $this->reset('password');

        if (! $valid || ! in_array($user->status, ['active', 'pending_email'], true)) {
            foreach ($limits as $key => $limit) {
                RateLimiter::hit($key, 60);
            }
            if (RateLimiter::attempts('login-ip:'.$ip) === 3) {
                Log::warning('Repeated login failures.', ['ip' => $ip]);
            }
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi yang Anda masukkan salah.']);
        }

        Auth::getProvider()->rehashPasswordIfRequired($user, $credentials);
        RateLimiter::clear('login-pair:'.$account.'|'.$ip);
        RateLimiter::clear('login-account:'.$account);

        if ($user->status === 'pending_email' || $user->isSuperAdmin()) {
            $challenge->send($user);
            $this->redirect(route('verification.notice', absolute: false));

            return;
        }

        $challenge->cancel();
        $this->redirectIntended(default: app(AccountLogin::class)->signIn($user, $this->remember, true));
    }

    private function needsCaptcha(): bool
    {
        return RateLimiter::attempts('login-ip:'.request()->ip()) >= 3 && app(Turnstile::class)->enabled();
    }

    public function render(): View
    {
        return view('livewire.auth.login', [
            'needsCaptcha' => $this->needsCaptcha(),
        ]);
    }
}
