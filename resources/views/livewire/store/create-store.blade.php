<div>
    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Buat Toko Servis</h1>
    <p class="mt-2 mb-6 text-sm leading-relaxed text-[var(--muted)]">Masukkan nama toko untuk mulai menerima order. Informasi lainnya bisa Anda lengkapi nanti di Pengaturan Toko.</p>

    <form wire:submit="createStore" class="space-y-5">
        <div>
            <label for="name" class="auth-label">Nama toko atau konter</label>
            <input wire:model="name" type="text" id="name" autocomplete="organization" required autofocus maxlength="255"
                placeholder="Maju Jaya Cell &amp; Service" class="auth-field" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
            @error('name')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="auth-label">WhatsApp toko</label>
                <input wire:model="phone" type="tel" id="phone" autocomplete="tel" maxlength="20" placeholder="081234567890"
                    class="auth-field" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                @error('phone')
                    <p role="alert" class="auth-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="email" class="auth-label">Email toko</label>
                <input wire:model="email" type="email" id="email" autocomplete="email" maxlength="255" placeholder="toko@email.com"
                    class="auth-field" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                @error('email')
                    <p role="alert" class="auth-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="address" class="auth-label">Alamat toko</label>
            <textarea wire:model="address" id="address" rows="3" autocomplete="street-address" maxlength="500"
                placeholder="Nama jalan, nomor, kecamatan, dan kota" class="auth-field" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"></textarea>
            @error('address')
                <p role="alert" class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex gap-3 rounded-xl border border-blue-400/35 bg-[var(--tint)] p-4 text-sm leading-relaxed">
            <i data-lucide="info" class="mt-0.5 size-5 shrink-0 text-[var(--accent)]" aria-hidden="true"></i>
            <p>Kami mengisi kontak toko dari akun Anda. Jika toko memiliki nomor WhatsApp atau email sendiri, ubah di atas sebelum menyimpan.</p>
        </div>

        <x-button type="submit" class="auth-action" loading="createStore">
            Simpan &amp; Masuk ke Dashboard
        </x-button>
    </form>
</div>
