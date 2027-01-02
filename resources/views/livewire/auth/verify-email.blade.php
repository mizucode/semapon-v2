<div>
    <div class="mb-6 flex size-14 items-center justify-center rounded-2xl bg-[var(--tint)] text-[var(--accent)]">
        <i data-lucide="mail-check" class="size-7" aria-hidden="true"></i>
    </div>
    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Verifikasi Email</h1>

    @if ($details)
        <div wire:key="challenge-{{ $version }}" class="mt-4 space-y-6"
            x-data="{
                start: Date.now(), elapsed: 0, timer: null,
                init() { this.timer = setInterval(() => this.elapsed = Math.floor((Date.now() - this.start) / 1000), 500) },
                destroy() { clearInterval(this.timer) },
                get canResend() { return this.elapsed < {{ $details['resend'] }} },
                get remaining() { return Math.max(0, {{ $details['expires'] }} - this.elapsed) },
                get cooldown() { return Math.max(0, {{ $details['cooldown'] }} - this.elapsed) },
                clock(seconds) { return [Math.floor(seconds / 60), seconds % 60].map(n => String(n).padStart(2, '0')).join(':') }
            }">
            <p class="leading-relaxed text-[var(--muted)]">
                Masukkan enam digit kode yang kami kirim ke
                <strong class="break-all text-[var(--ink)]">{{ $details['email'] }}</strong>.
            </p>
            @if (session('status'))
                <p role="status" class="rounded-xl bg-[var(--tint)] p-3 text-sm">{{ session('status') }}</p>
            @endif

            @if ($editing && $details['editable'])
                <form wire:submit="resend" wire:key="change-email" class="space-y-4">
                    <div>
                        <label for="new-email" class="auth-label">Alamat email baru</label>
                        <input type="email" id="new-email" wire:model="email" autocomplete="email" class="auth-field" maxlength="255" required>
                        <p class="mt-2 text-sm text-[var(--muted)]">Alamat akun akan berubah setelah kode baru diverifikasi.</p>
                    </div>
                    <x-button type="submit" class="auth-action" loading="resend" x-bind:disabled="!canResend || cooldown > 0">
                        <span x-text="cooldown ? 'Kirim kode dalam ' + clock(cooldown) : 'Kirim kode ke email baru'">Kirim kode ke email baru</span>
                    </x-button>
                    <button type="button" wire:click="$set('editing', false)" class="w-full cursor-pointer text-sm text-[var(--accent)] hover:underline">Batal</button>
                </form>
            @else
                <form wire:submit="verifyCode" wire:key="enter-code" class="space-y-5">
                    <div>
                        <label for="code" class="auth-label">Kode verifikasi</label>
                        <div class="relative" x-data="{ focused: false }">
                            <input id="code" type="text" wire:model="code" inputmode="numeric" autocomplete="one-time-code"
                                aria-describedby="otp-time" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                                class="absolute inset-0 z-10 size-full cursor-text opacity-0" required pattern="[0-9]{6}"
                                x-on:focus="focused = true" x-on:blur="focused = false"
                                x-on:click="$el.setSelectionRange($el.value.length, $el.value.length)"
                                x-on:input.capture="$el.value = $el.value.replace(/\D/g, '').slice(0, 6)"
                                x-on:paste.prevent="$wire.code = $event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6)">
                            <div class="grid grid-cols-6 gap-2 sm:gap-3" aria-hidden="true">
                                @for ($i = 0; $i < 6; $i++)
                                    <span class="flex h-14 items-center justify-center rounded-lg border bg-[var(--field)] text-2xl font-semibold tabular-nums sm:h-16"
                                        x-bind:class="focused && Math.min($wire.code.length, 5) === {{ $i }} ? 'border-[var(--accent)] ring-2 ring-blue-200' : 'border-[var(--edge)]'"
                                        x-text="$wire.code[{{ $i }}] || ''"></span>
                                @endfor
                            </div>
                        </div>
                        @error('code') <p role="alert" class="auth-error">{{ $message }}</p> @enderror
                    </div>
                    <p id="otp-time" class="text-center text-sm tabular-nums text-[var(--muted)]"
                        x-text="remaining ? 'Kode berlaku ' + clock(remaining) : 'Kode sudah kedaluwarsa.'">Kode berlaku 5 menit.</p>
                    <x-button type="submit" class="auth-action" loading="verifyCode" x-bind:disabled="!remaining || $wire.code.length !== 6">
                        Verifikasi dan masuk
                    </x-button>
                </form>
                    <div x-show="canResend" class="space-y-3 text-center text-sm">
                        <button type="button" wire:click="resend" wire:loading.attr="disabled" x-bind:disabled="cooldown > 0"
                            class="cursor-pointer font-semibold text-[var(--accent)] disabled:cursor-default disabled:text-[var(--muted)]"
                            x-text="cooldown ? 'Kirim ulang kode dalam ' + clock(cooldown) : 'Kirim ulang kode'">Kirim ulang kode</button>
                        @if ($details['editable'])
                            <p class="text-[var(--muted)]">Salah email?
                                <button type="button" wire:click="$set('editing', true)" class="cursor-pointer font-medium text-[var(--accent)] hover:underline">Ganti alamat email</button>
                            </p>
                        @endif
                    </div>
            @endif
            <p x-show="!canResend" x-cloak class="text-sm">Silakan masuk kembali jika Anda memerlukan kode baru.</p>
            @error('email') <p role="alert" class="auth-error">{{ $message }}</p> @enderror
        </div>
    @else
        <p role="alert" class="mt-4 text-sm text-[var(--error)]">{{ $errors->first() ?: 'Sesi verifikasi berakhir. Silakan masuk kembali.' }}</p>
    @endif
    <div class="mt-6 border-t border-[var(--line)] pt-5 text-center">
        <button type="button" wire:click="cancelCode" class="cursor-pointer text-sm font-medium text-[var(--muted)] hover:underline">Kembali ke login</button>
    </div>
</div>
