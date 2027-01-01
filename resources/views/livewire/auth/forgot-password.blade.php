<div>
    <h1 class="mb-6 text-3xl font-bold tracking-tight sm:text-4xl">Lupa Kata Sandi</h1>
    @if ($status)
        <p role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ $status }}</p>
    @else
        <div class="mb-6 flex gap-3 rounded-xl border border-blue-400/35 bg-[var(--tint)] p-4 text-sm leading-relaxed">
            <i data-lucide="mail" class="mt-0.5 size-5 shrink-0 text-[var(--accent)]" aria-hidden="true"></i>
            <p>Masukkan email yang terdaftar di Semapon. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>
        </div>
    @endif
    <form wire:submit="sendResetLink" class="space-y-5">
        <div>
            <label for="email" class="auth-label">Email</label>
            <input wire:model="email" type="email" id="email" autocomplete="email" required autofocus placeholder="nama@email.com"
                class="auth-field" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <x-button type="submit" class="auth-action" loading="sendResetLink">
            Kirim Tautan Pemulihan
        </x-button>
    </form>
    <x-button :href="route('login')" variant="outline" class="auth-action auth-alt mt-4">
        Kembali ke Halaman Masuk
    </x-button>
</div>
