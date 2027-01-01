<?php

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('components.layouts.auth', ['title' => 'Lupa Kata Sandi', 'subtitle' => 'Kami akan membantu Anda memulihkan akses ke akun Anda'])]
class ForgotPassword extends Component
{
    #[Rule('required|email|max:255')]
    public string $email = '';

    public ?string $status = null;

    public function sendResetLink(): void
    {
        $this->validate();

        if (RateLimiter::hit('reset-ip:'.request()->ip(), 900) <= 5
            && RateLimiter::hit('reset-address:'.hash('sha256', strtolower($this->email)), 3600) <= 3) {
            Password::sendResetLink(['email' => $this->email]);
        }

        $this->status = 'Jika akun terdaftar dan permintaan diizinkan, tautan pemulihan akan dikirim ke email Anda.';
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
