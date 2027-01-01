<div>
    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Buat Kata Sandi Baru</h1>
    <p class="mt-2 mb-6 text-sm leading-relaxed text-[var(--muted)]">Masukkan kata sandi baru untuk akun Semapon Anda, lalu ketik ulang untuk mengonfirmasi.</p>
    <form wire:submit="resetPassword" class="space-y-5">
        <div>
            <label for="email" class="auth-label">Email</label>
            <input wire:model="email" type="email" id="email" autocomplete="email" required readonly
                class="auth-field text-[var(--muted)]" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <x-auth-password label="Kata sandi baru" autofocus />
        <x-auth-password field="password_confirmation" label="Konfirmasi kata sandi baru" />
        <x-button type="submit" class="auth-action" loading="resetPassword">
            Simpan Kata Sandi Baru
        </x-button>
    </form>
    <x-button :href="route('password.request')" variant="outline" class="auth-action auth-alt mt-4">
        Minta Tautan Baru
    </x-button>
</div>
