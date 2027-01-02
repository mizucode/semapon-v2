<?php

namespace App\Livewire\Profile;

use App\Notifications\AccessCode;
use App\Notifications\EmailChanged;
use App\Services\IndonesianPhone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Profil & Keamanan', 'breadcrumbs' => [['label' => 'Profil & Keamanan']]])]
class UserProfile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $emailPassword = '';

    public string $emailCode = '';

    #[Locked]
    public ?string $pendingEmail = null;

    public string $phone = '';

    public bool $showAvatarModal = false;

    public ?string $current_avatar_path = null;

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public string $logout_other_password = '';

    public function mount(): void
    {
        $user = Auth::user();

        if ($user) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = IndonesianPhone::national($user->phone);
            $this->current_avatar_path = $user->avatar_path;
        }
    }

    public function saveCroppedAvatar(string $dataUrl): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        if (! preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/', $dataUrl, $matches)) {
            $this->addError('avatar', 'Format gambar foto profil tidak valid.');

            return;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            $this->addError('avatar', 'Ukuran gambar foto profil maksimal 2MB.');

            return;
        }

        $imageInfo = @getimagesizefromstring($binary);
        if ($imageInfo === false || $imageInfo[0] <= 0 || $imageInfo[0] !== $imageInfo[1]) {
            $this->addError('avatar', 'Foto profil wajib berukuran rasio 1:1 (persegi).');

            return;
        }

        $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $avatarPath = "avatars/{$user->id}/avatar_".Str::ulid().".{$ext}";

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        Storage::disk('public')->put($avatarPath, $binary);

        $user->avatar_path = $avatarPath;
        $user->save();

        $this->current_avatar_path = $avatarPath;
        $this->showAvatarModal = false;
        $this->resetErrorBag('avatar');

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Foto Profil Diperbarui',
            'message' => 'Foto profil 1:1 Anda berhasil disimpan.',
        ]);
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->avatar_path) {
            return;
        }

        Storage::disk('public')->delete($user->avatar_path);
        $user->avatar_path = null;
        $user->save();

        $this->current_avatar_path = null;
        $this->showAvatarModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Foto Profil Dihapus',
            'message' => 'Foto profil telah dikembalikan ke inisial nama.',
        ]);
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', 'string', new IndonesianPhone],
        ]);

        if ($user->email !== $validated['email']) {
            if (RateLimiter::hit('email-change:'.$user->id, 3600) > 3) {
                $this->reset('emailPassword');
                $this->addError('email', 'Maksimal tiga permintaan perubahan email per jam.');

                return;
            }

            try {
                $this->validate(['emailPassword' => 'required|string|max:1024|current_password']);
            } finally {
                $this->reset('emailPassword');
            }

            $code = (string) random_int(100000, 999999);
            Notification::route('mail', $validated['email'])->notify(new AccessCode($code));
            $this->pendingEmail = $validated['email'];
            $this->reset('emailCode');
            Cache::put('email-code:'.$user->id, [
                'digest' => $this->emailDigest($code),
                'changes' => $validated,
            ], now()->addMinutes(5));

            return;
        }

        $user->fill($validated);
        $user->save();

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Profil Diperbarui',
            'message' => 'Informasi profil akun Anda berhasil disimpan.',
        ]);
    }

    private function emailDigest(string $code): string
    {
        $user = Auth::user();

        return hash_hmac('sha256', implode('|', [$user->id, $user->email, $user->password, $this->pendingEmail, $code, session()->getId()]), config('app.key'));
    }

    public function confirmEmail(): void
    {
        $user = Auth::user();
        $key = 'email-code:'.$user->id;
        $pending = Cache::get($key);
        $this->validate(['emailCode' => 'required|digits:6']);
        if (! $pending || RateLimiter::hit('email-check:'.$user->id, 300) > 5
            || ! hash_equals($pending['digest'], $this->emailDigest($this->emailCode))
            || ! Cache::add('email-consumed:'.$pending['digest'], true, 300)) {
            $this->addError('emailCode', 'Kode salah, dibatasi, atau kedaluwarsa. Minta kode baru bila perlu.');

            return;
        }

        $this->validate(['pendingEmail' => 'required|email|unique:users,email']);
        $oldEmail = $user->email;
        $user->forceFill([...$pending['changes'], 'google_id' => null, 'email_verified_at' => now(), 'remember_token' => Str::random(60)])->save();
        $this->revokeOtherSessions();
        Cache::forget($key);
        $this->reset('pendingEmail', 'emailCode');
        $this->email = $user->email;
        Log::info('Account email changed', ['user_id' => $user->id]);
        Notification::route('mail', $oldEmail)->notify(new EmailChanged);
        $this->dispatch('toast', ['type' => 'success', 'title' => 'Email berhasil diverifikasi', 'message' => 'Gunakan email baru saat masuk.']);
    }

    private function revokeOtherSessions(): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))->where('user_id', auth()->id())
                ->where('id', '!=', session()->getId())->delete();
        }
        session()->migrate(true);
    }

    public function updatePassword(): void
    {
        $user = Auth::user();
        if ($user->needs_password_setup && (! $user->google_id || session('password_setup_until', 0) <= now()->timestamp)) {
            $this->reset('new_password', 'new_password_confirmation');
            $this->addError('new_password', 'Keluar dan masuk kembali dengan Google untuk membuat kata sandi.');

            return;
        }

        $this->validate([
            'current_password' => $user->needs_password_setup ? ['exclude'] : ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'confirmed', 'max:128', Password::defaults()],
        ]);

        session()->forget('password_setup_until');
        $user->update([
            'password' => Hash::make($this->new_password),
        ]);

        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $this->revokeOtherSessions();
        Log::info('Account password changed', ['user_id' => $user->id]);
        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Kata Sandi Diperbarui',
            'message' => 'Kata sandi akun Anda berhasil diubah.',
        ]);
    }

    public function logoutOtherDevices(): void
    {
        $this->validate([
            'logout_other_password' => ['required', 'string', 'current_password'],
        ]);

        Auth::logoutOtherDevices($this->logout_other_password);
        $this->revokeOtherSessions();

        $this->reset('logout_other_password');

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Sesi Lain Dikeluarkan',
            'message' => 'Semua sesi perangkat lain berhasil dikeluarkan.',
        ]);
    }

    public function render()
    {
        return view('livewire.profile.user-profile', [
            'user' => Auth::user(),
        ]);
    }
}
