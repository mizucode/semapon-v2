<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\EmailChallenge;
use App\Services\IndonesianPhone;
use App\Services\Turnstile;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth', ['title' => 'Daftar Akun SEMAPON', 'subtitle' => 'Mulai kelola konter servis HP Anda lebih rapi dan profesional'])]
class Register extends Component
{
    public string $captcha = '';

    public string $website = '';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'phone' => ['required', 'string', new IndonesianPhone],
            'password' => ['required', 'string', 'confirmed', 'max:128', Password::defaults()],
        ];
    }

    public function register(Turnstile $turnstile, EmailChallenge $challenge): void
    {
        abort_if(Auth::check(), 403);
        $ip = request()->ip();

        if ($this->website !== '' || RateLimiter::hit('register-attempt:'.$ip, 60) > 10) {
            throw ValidationException::withMessages(['email' => 'Pendaftaran dibatasi. Silakan coba lagi nanti.']);
        }

        $validated = $this->validate();

        try {
            $turnstile->verify($this->captcha, 'register');
        } finally {
            $this->reset('captcha');
            $this->dispatch('reset-turnstile');
        }

        if (RateLimiter::hit('register-short:'.$ip, 900) > 3 || RateLimiter::hit('register-day:'.$ip, 86400) > 10) {
            Log::warning('Public registration limit reached.', ['ip' => $ip]);
            throw ValidationException::withMessages(['email' => 'Pendaftaran dibatasi. Silakan coba lagi nanti.']);
        }

        $user = User::firstOrCreate(['email' => $validated['email']], [
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'status' => 'pending_email',
        ]);

        if (! $user->wasRecentlyCreated) {
            throw ValidationException::withMessages(['email' => 'Pendaftaran tidak dapat dilanjutkan. Coba masuk atau gunakan lupa sandi.']);
        }

        event(new Registered($user));

        $this->reset('password', 'password_confirmation');
        $challenge->send($user, registration: true);
        $this->redirect(route('verification.notice', absolute: false));
    }

    public function render(): View
    {
        return view('livewire.auth.register');
    }
}
