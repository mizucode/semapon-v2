<div>
    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl" x-text="en ? 'Create an account' : 'Daftar Akun Baru'">Daftar Akun Baru</h1>
    <p class="mt-2 mb-6 text-sm leading-relaxed text-[var(--muted)]" x-text="en ? 'Create an owner account to set up your repair shop.' : 'Buat akun pemilik untuk mulai mengelola toko servis Anda.'">Buat akun pemilik untuk mulai mengelola toko servis Anda.</p>
    <form wire:submit="register" class="space-y-4">
        <div>
            <label for="name" class="auth-label" x-text="en ? 'Full name' : 'Nama lengkap'">Nama lengkap</label>
            <input wire:model="name" type="text" id="name" required autocomplete="name" class="auth-field"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" :placeholder="en ? 'Your full name' : 'Nama lengkap Anda'">
            @error('name')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="email" class="auth-label">Email</label>
            <input wire:model="email" type="email" id="email" autocomplete="email" required placeholder="nama@email.com"
                class="auth-field" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="phone" class="auth-label" x-text="en ? 'WhatsApp or phone number' : 'Nomor WhatsApp atau HP'">Nomor WhatsApp atau HP</label>
            <input wire:model="phone" type="tel" id="phone" required autocomplete="tel" inputmode="numeric" maxlength="16"
                placeholder="081234567890" class="auth-field" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                x-on:keydown="
                    if ($event.key.length === 1 && !/\d/.test($event.key) && !$event.ctrlKey && !$event.metaKey && !$event.altKey) {
                        $event.preventDefault();
                    }
                "
                x-on:paste="
                    $event.preventDefault();
                    let pasted = ($event.clipboardData || window.clipboardData).getData('text') || '';
                    let digits = pasted.replace(/\D/g, '');
                    if (digits.startsWith('628')) {
                        digits = '08' + digits.slice(3);
                    } else if (digits.startsWith('62')) {
                        digits = '0' + digits.slice(2);
                    } else if (digits.startsWith('8')) {
                        digits = '08' + digits.slice(1);
                    } else if (digits.length >= 2 && digits.startsWith('0') && digits[1] !== '8') {
                        digits = '08' + digits.slice(1);
                    } else if (digits.length >= 1 && !digits.startsWith('0')) {
                        digits = '08' + digits;
                    }
                    digits = digits.slice(0, 16);
                    $el.value = digits;
                    $wire.phone = digits;
                "
                x-on:input="
                    let val = $el.value.replace(/\D/g, '');
                    if (val.startsWith('628')) {
                        val = '08' + val.slice(3);
                    } else if (val.startsWith('62')) {
                        val = '0' + val.slice(2);
                    } else if (val.startsWith('8')) {
                        val = '08' + val.slice(1);
                    } else if (val.length >= 2 && val.startsWith('0') && val[1] !== '8') {
                        val = '08' + val.slice(1);
                    } else if (val.length >= 1 && !val.startsWith('0')) {
                        val = '08' + val;
                    }
                    val = val.slice(0, 16);
                    if ($el.value !== val) {
                        $el.value = val;
                    }
                    $wire.phone = val;
                "
            >
            @error('phone')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
            <x-auth-password />
            <x-auth-password field="password_confirmation" />
        </div>
        <div>
            <div class="flex items-start gap-2.5 text-sm leading-relaxed text-[var(--muted)]">
                <input id="terms" wire:model="terms" type="checkbox" class="mt-1 size-4 shrink-0 cursor-pointer accent-primary-600" aria-labelledby="terms-label">
                <span id="terms-label">
                    <label for="terms" class="cursor-pointer">Saya menyetujui</label>
                    <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="font-medium text-primary-600 underline underline-offset-2 hover:text-primary-700">Syarat dan Ketentuan Layanan</a>
                    serta
                    <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-medium text-primary-600 underline underline-offset-2 hover:text-primary-700">Kebijakan Privasi</a> SEMAPON.
                </span>
            </div>
            @error('terms')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>
        <x-button type="submit" class="auth-action" loading="register">
            <span x-text="en ? 'Create account' : 'Daftar Sekarang'">Daftar Sekarang</span>
        </x-button>
    </form>
    <div class="my-5 flex items-center gap-4 text-sm text-[var(--muted)]">
        <span class="h-px flex-1 bg-[var(--line)]"></span>
        <span x-text="en ? 'Already have an account?' : 'Sudah punya akun?'">Sudah punya akun?</span>
        <span class="h-px flex-1 bg-[var(--line)]"></span>
    </div>
    <x-button :href="route('login')" variant="outline" class="auth-action auth-alt">
        <span x-text="en ? 'Sign in' : 'Masuk'">Masuk</span>
    </x-button>
</div>

