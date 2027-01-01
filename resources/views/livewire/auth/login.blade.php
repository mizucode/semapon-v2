<div>
    <h1 class="mb-6 text-3xl font-bold tracking-tight sm:text-4xl" x-text="en ? 'Sign in' : 'Masuk Akun'">Masuk Akun</h1>
    @if (session('status'))
        <p role="status" class="mb-5 rounded-xl border border-[var(--line)] bg-[var(--field)] p-4 text-sm">{{ session('status') }}</p>
    @endif
    <div class="mb-6 flex gap-3 rounded-xl border border-blue-400/35 bg-[var(--tint)] p-4 text-sm leading-relaxed">
        <i data-lucide="info" class="mt-0.5 size-5 shrink-0 text-[var(--accent)]"></i>
        <span x-text="en ? 'Use the email and password registered with your shop.' : 'Gunakan email dan kata sandi yang terdaftar di toko Anda.'">Gunakan email dan kata sandi yang terdaftar di toko Anda.</span>
    </div>
    <form wire:submit="login" class="space-y-5">
        <div>
            <label for="email" class="auth-label">Email</label>
            <input wire:model="email" type="email" id="email" autocomplete="email" required placeholder="nama@email.com"
                class="auth-field" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <x-auth-password autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <label class="flex cursor-pointer items-center gap-2 text-[var(--muted)]">
                <input wire:model="remember" type="checkbox" class="size-4 accent-primary-600">
                <span x-text="en ? 'Remember me' : 'Ingat saya'">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-[var(--accent)] hover:underline" x-text="en ? 'Forgot password?' : 'Lupa sandi?'">Lupa sandi?</a>
        </div>
        <x-button type="submit" class="auth-action" loading="login">
            <span x-text="en ? 'Sign in' : 'Masuk'">Masuk</span>
        </x-button>
    </form>
    <div class="my-5 flex items-center gap-4 text-sm text-[var(--muted)]">
        <span class="h-px flex-1 bg-[var(--line)]"></span>
        <span x-text="en ? 'New to Semapon?' : 'Belum punya akun?'">Belum punya akun?</span>
        <span class="h-px flex-1 bg-[var(--line)]"></span>
    </div>
    <x-button :href="route('register')" variant="outline" class="auth-action auth-alt">
        <span x-text="en ? 'Create an account' : 'Buat akun baru'">Buat akun baru</span>
    </x-button>
</div>

