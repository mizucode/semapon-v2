<?php

namespace App\Livewire\Auth;

use App\Services\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ConfirmAction extends Component
{
    #[Locked]
    public bool $visible = false;

    public string $password = '';

    public string $captcha = '';

    #[On('confirm-dashboard-action')]
    public function open(): void
    {
        abort_unless(auth()->check() && session('dashboard_confirmation.user') === auth()->id(), 403);
        $this->resetValidation();
        $this->visible = true;
    }

    public function dismiss(): void
    {
        $this->reset();
        session()->forget('dashboard_confirmation');
    }

    public function confirm(Turnstile $turnstile): void
    {
        abort_unless(auth()->check() && session('dashboard_confirmation.user') === auth()->id(), 403);
        if (RateLimiter::hit('dashboard-confirm:'.auth()->id(), 300) > 5) {
            $this->reset('password');
            $this->addError('password', 'Terlalu banyak percobaan. Coba lagi dalam lima menit.');

            return;
        }

        try {
            $this->validate(['password' => 'required|string|max:1024|current_password']);
            if (session('dashboard_confirmation.captcha')) {
                $turnstile->verify($this->captcha, 'dashboard');
                session()->put('dashboard_captcha_until', now()->addMinutes(5)->timestamp);
            }
        } finally {
            $this->reset('password', 'captcha');
            $this->dispatch('reset-turnstile');
        }

        session()->put('auth.password_confirmed_at', now()->timestamp);
        $this->dismiss();
        $this->dispatch('toast', ['type' => 'success', 'title' => 'Identitas terverifikasi', 'message' => 'Silakan ulangi tindakan Anda.']);
    }

    public function render(): View
    {
        return view('livewire.auth.confirm-action');
    }
}
