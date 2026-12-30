<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Profil & Keamanan', 'breadcrumbs' => [['label' => 'Profil & Keamanan']]])]
class UserProfile extends Component
{
    public string $name = '';

    public string $email = '';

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
            $this->phone = $user->phone ?? '';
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
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $user->fill($validated);
        $user->save();

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Profil Diperbarui',
            'message' => 'Informasi profil akun Anda berhasil disimpan.',
        ]);
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = Auth::user();
        $user->update([
            'password' => Hash::make($this->new_password),
        ]);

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
