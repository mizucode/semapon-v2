<div>
    @if ($visible)
        <x-modal title="Konfirmasi identitas" maxWidth="md" class="z-[9999]" close="$wire.dismiss()">
            @if (auth()->user()->needs_password_setup)
                <p class="mb-4 text-sm text-slate-600">Buat kata sandi di profil sebelum mengonfirmasi tindakan ini.</p>
                <x-button :href="route(auth()->user()->isSuperAdmin() ? 'superadmin.profile' : 'profile')">Buka profil</x-button>
            @else
                <form wire:submit="confirm" class="space-y-4">
                    <p class="text-sm text-slate-600">Masukkan kata sandi Anda. Setelah berhasil, ulangi tindakan yang baru Anda pilih.</p>
                    <label for="confirm-dashboard-password" class="block text-sm font-medium">Kata sandi saat ini</label>
                    <input id="confirm-dashboard-password" type="password" wire:model="password" autocomplete="current-password" required class="w-full rounded-lg border border-slate-300 p-3">
                    @error('password') <p role="alert" class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    @if (session('dashboard_confirmation.captcha'))
                        <x-turnstile action="dashboard" />
                    @endif
                    <div class="flex justify-end gap-2">
                        <x-button variant="outline" wire:click="dismiss" loading="dismiss">Batal</x-button>
                        <x-button type="submit" loading="confirm">Verifikasi</x-button>
                    </div>
                </form>
            @endif
        </x-modal>
    @endif
</div>
