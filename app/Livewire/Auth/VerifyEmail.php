<?php

namespace App\Livewire\Auth;

use App\Services\AccountLogin;
use App\Services\EmailChallenge;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.auth', ['title' => 'Verifikasi Email'])]
class VerifyEmail extends Component
{
    #[Locked]
    public string $version = '';

    public string $code = '';

    public string $email = '';

    public bool $editing = false;

    public function mount(EmailChallenge $challenge): void
    {
        $details = $challenge->details();
        if (! $details) {
            $this->redirect(route('login', absolute: false));

            return;
        }

        $this->version = $details['version'];
    }

    public function verifyCode(EmailChallenge $challenge, AccountLogin $login): void
    {
        abort_if(Auth::check(), 403);
        $this->validate(['code' => 'required|digits:6'], [
            'code.required' => 'Masukkan kode verifikasi.',
            'code.digits' => 'Kode harus terdiri dari enam angka.',
        ]);

        try {
            [$user, $passwordConfirmed, $pending] = $challenge->verify($this->version, $this->code);
        } finally {
            $this->reset('code');
        }
        if ($user->isSuperAdmin()) {
            session()->put('admin_verified_id', $user->id);
        }
        $destination = $login->signIn($user, passwordConfirmed: $passwordConfirmed);
        if ($pending && ! $user->memberships()->exists()) {
            session()->forget('url.intended');
            $this->redirect(route('stores.create', absolute: false));

            return;
        }

        $this->redirectIntended(default: $destination);
    }

    public function resend(EmailChallenge $challenge): void
    {
        abort_if(Auth::check(), 403);
        if ($this->editing) {
            $this->email = strtolower(trim($this->email));
            $this->validate(['email' => ['required', 'email', 'max:255']], [
                'email.required' => 'Masukkan alamat email baru.',
                'email.email' => 'Masukkan alamat email yang valid.',
            ]);
        }
        $challenge->resend($this->version, $this->editing ? $this->email : null);
        $this->reset('code', 'email', 'editing');
        $this->resetValidation();
        $this->version = $challenge->details()['version'];
        session()->flash('status', 'Kode baru terkirim. Gunakan kode terakhir yang Anda terima.');
    }

    public function cancelCode(EmailChallenge $challenge): void
    {
        abort_if(Auth::check(), 403);
        if ($this->version === ($challenge->details()['version'] ?? null)) {
            $challenge->cancel();
        }
        $this->redirect(route('login', absolute: false));
    }

    public function render(): View
    {
        $details = app(EmailChallenge::class)->details();

        return view('livewire.auth.verify-email', [
            'details' => ($details['version'] ?? null) === $this->version ? $details : null,
        ]);
    }
}
