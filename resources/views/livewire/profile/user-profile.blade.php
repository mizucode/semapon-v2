<div class="space-y-4 sm:space-y-6">
    <div class="flex items-center gap-2.5">
        <a
            href="{{ route('menu') }}"
            wire:navigate
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
            aria-label="Kembali ke Menu"
        >
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
            <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Pengaturan Profil & Keamanan</h1>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- 1. Informasi Profil -->
        <div class="lg:col-span-2 space-y-4 sm:space-y-6">
            @if (\App\Services\GoogleOAuth::configured())
                <section class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
                    <h2 class="font-semibold text-slate-900">Login dengan Google</h2>
                    @if (session('google_status'))
                        <p role="status" class="text-sm">{{ session('google_status') }}</p>
                    @endif
                    @if (auth()->user()->google_id)
                        <p class="text-sm text-slate-600">Terhubung ke {{ auth()->user()->email }}. Koneksi Google akan terputus jika email profil diubah.</p>
                    @else
                        <form method="POST" action="{{ route('google.link') }}" class="space-y-3">
                            @csrf
                            <p class="text-sm text-slate-600">Konfirmasi kata sandi Semapon, lalu pilih akun Google dengan email {{ auth()->user()->email }}.</p>
                            <label for="google-password" class="block text-sm font-medium">Kata sandi Semapon</label>
                            <input id="google-password" type="password" name="password" autocomplete="current-password" required maxlength="1024" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                            <x-button type="submit" variant="outline">Hubungkan akun Google</x-button>
                        </form>
                    @endif
                </section>
            @endif
            <x-card rounded="rounded-lg" title="Foto Profil">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="relative w-20 h-20 rounded-full bg-primary-600 text-white overflow-hidden flex items-center justify-center font-bold text-2xl shrink-0 ring-2 ring-slate-100">
                        @if ($current_avatar_path)
                            <img src="{{ asset('storage/' . $current_avatar_path) }}" class="w-full h-full object-cover" alt="Foto Profil">
                        @else
                            {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                        @endif
                    </div>

                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-button
                                type="button"
                                variant="outline"
                                size="sm"
                                icon="camera"
                                wire:click="$set('showAvatarModal', true)"
                            >
                                {{ $current_avatar_path ? 'Ganti Foto' : 'Unggah Foto' }}
                            </x-button>

                            @if ($current_avatar_path)
                                <x-button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    icon="trash-2"
                                    wire:click="removeAvatar"
                                    loading="removeAvatar"
                                    class="text-rose-600 hover:text-rose-700 hover:bg-rose-50"
                                >
                                    Hapus Foto
                                </x-button>
                            @endif
                        </div>

                        <p class="text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal 2MB (rasio 1:1).</p>
                        @error('avatar')
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-card>

            <x-card rounded="rounded-lg" title="Informasi Akun">
                <form x-data wire:submit="updateProfile" class="space-y-4">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                        <input
                            wire:model="name"
                            type="text"
                            id="name"
                            autocomplete="name"
                            required
                            class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('name') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                            <input
                                wire:model="email"
                                type="email"
                                id="email"
                                @readonly($user->needs_password_setup)
                                autocomplete="email"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('email') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                            >
                            @if ($user->needs_password_setup)
                                <p class="mt-1 text-xs text-slate-500">Buat kata sandi sebelum mengubah email.</p>
                            @endif
                            @error('email')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">No. WhatsApp / HP</label>
                            <x-phone-input wire:model="phone" id="phone" required />
                            @error('phone')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div x-show="$wire.email !== @js(auth()->user()->email)" x-cloak>
                        <label for="emailPassword" class="text-sm font-medium">Konfirmasi kata sandi untuk mengganti email</label>
                        <input type="password" id="emailPassword" wire:model="emailPassword" autocomplete="current-password" class="mt-2 w-full rounded-lg border border-slate-200 p-3">
                        @error('emailPassword') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-2 flex flex-col sm:flex-row sm:justify-end">
                        <x-button
                            type="submit"
                            variant="primary"
                            loading="updateProfile"
                            icon="save"
                            class="w-full sm:w-auto"
                        >
                            Simpan Perubahan
                        </x-button>
                    </div>
                </form>
                @if ($pendingEmail)
                    <form wire:submit="confirmEmail" class="mt-4 space-y-3 border-t pt-4">
                        <label for="emailCode" class="text-sm">Masukkan kode yang dikirim ke {{ $pendingEmail }} dalam 5 menit. Alamat lama tetap berlaku sampai verifikasi berhasil.</label>
                        <input id="emailCode" wire:model="emailCode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required class="w-full rounded-lg border border-slate-200 p-3">
                        @error('emailCode') <p role="alert" class="text-sm text-rose-600">{{ $message }}</p> @enderror
                        @error('pendingEmail') <p role="alert" class="text-sm text-rose-600">{{ $message }}</p> @enderror
                        <x-button type="submit" loading="confirmEmail">Verifikasi email</x-button>
                    </form>
                @endif
            </x-card>

            <!-- 2. Ubah Kata Sandi -->
            <x-card rounded="rounded-lg" :title="$user->needs_password_setup ? 'Buat Kata Sandi' : 'Ubah Kata Sandi'">
                <form wire:submit="updatePassword" class="space-y-4">
                    @if ($user->needs_password_setup)
                        <p class="text-sm text-slate-600">Buat kata sandi untuk masuk dengan email dan mengonfirmasi tindakan sensitif. Anda bisa membuatnya dalam 10 menit setelah masuk dengan Google.</p>
                    @else
                        <div x-data="{ show: false }">
                            <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                            <div class="relative">
                                <input
                                    wire:model="current_password"
                                    :type="show ? 'text' : 'password'"
                                    id="current_password"
                                    autocomplete="current-password"
                                    required
                                    placeholder="••••••••"
                                    class="block w-full rounded-lg border border-slate-200 pl-3.5 sm:pl-4 pr-11 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('current_password') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                                >
                                <button
                                    type="button"
                                    @click="show = !show"
                                    class="absolute inset-y-0 right-0 w-10 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                    :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                >
                                    <span x-show="!show" class="inline-flex"><i data-lucide="eye" class="w-4 h-4"></i></span>
                                    <span x-show="show" x-cloak class="inline-flex"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div x-data="{ show: false }">
                            <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                            <div class="relative">
                                <input
                                    wire:model="new_password"
                                    :type="show ? 'text' : 'password'"
                                    id="new_password"
                                    autocomplete="new-password"
                                    required
                                    placeholder="Minimal 8 karakter"
                                    class="block w-full rounded-lg border border-slate-200 pl-3.5 sm:pl-4 pr-11 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('new_password') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                                >
                                <button
                                    type="button"
                                    @click="show = !show"
                                    class="absolute inset-y-0 right-0 w-10 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                    :aria-label="show ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                                >
                                    <span x-show="!show" class="inline-flex"><i data-lucide="eye" class="w-4 h-4"></i></span>
                                    <span x-show="show" x-cloak class="inline-flex"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                                </button>
                            </div>
                            @error('new_password')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-data="{ show: false }">
                            <label for="new_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Sandi Baru</label>
                            <div class="relative">
                                <input
                                    wire:model="new_password_confirmation"
                                    :type="show ? 'text' : 'password'"
                                    id="new_password_confirmation"
                                    autocomplete="new-password"
                                    required
                                    placeholder="Ulangi kata sandi"
                                    class="block w-full rounded-lg border border-slate-200 pl-3.5 sm:pl-4 pr-11 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                >
                                <button
                                    type="button"
                                    @click="show = !show"
                                    class="absolute inset-y-0 right-0 w-10 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                    :aria-label="show ? 'Sembunyikan konfirmasi sandi' : 'Tampilkan konfirmasi sandi'"
                                >
                                    <span x-show="!show" class="inline-flex"><i data-lucide="eye" class="w-4 h-4"></i></span>
                                    <span x-show="show" x-cloak class="inline-flex"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex flex-col sm:flex-row sm:justify-end">
                        <x-button
                            type="submit"
                            variant="secondary"
                            loading="updatePassword"
                            icon="key-round"
                            class="w-full sm:w-auto"
                        >
                            {{ $user->needs_password_setup ? 'Buat Kata Sandi' : 'Perbarui Kata Sandi' }}
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- 3. Sidebar Akun & Keamanan Sesi -->
        <div class="space-y-4 sm:space-y-6">
            <x-card rounded="rounded-lg" title="Status Akun">
                <div class="divide-y divide-slate-100">
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0 text-xs">
                        <span class="text-slate-500 shrink-0">Status Akun</span>
                        <x-badge variant="success">Aktif</x-badge>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0 text-xs" x-data="{ copied: false }">
                        <span class="text-slate-500 shrink-0">User ID (ULID)</span>
                        @if($user?->id)
                            <button
                                type="button"
                                @click="navigator.clipboard?.writeText('{{ $user->id }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1.5 min-w-0 text-slate-600 hover:text-primary-600 transition-colors cursor-pointer"
                                title="Salin User ID"
                            >
                                <span class="text-xs font-mono truncate max-w-[150px] sm:max-w-[140px]">{{ $user->id }}</span>
                                <span x-show="!copied" class="inline-flex shrink-0 text-slate-400"><i data-lucide="copy" class="w-3.5 h-3.5"></i></span>
                                <span x-show="copied" x-cloak class="inline-flex shrink-0 text-emerald-600"><i data-lucide="check" class="w-3.5 h-3.5"></i></span>
                            </button>
                        @else
                            <span class="text-xs text-slate-600">-</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0 text-xs">
                        <span class="text-slate-500 shrink-0">Terdaftar Sejak</span>
                        <span class="text-slate-700 font-medium text-right">{{ $user->created_at?->format('d M Y') ?? '-' }}</span>
                    </div>
                </div>
            </x-card>

            <x-card rounded="rounded-lg" title="Keamanan Sesi Perangkat" subtitle="Keluarkan akun dari semua perangkat lain yang pernah login">
                <form wire:submit="logoutOtherDevices" class="space-y-3.5">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Jika Anda menduga akun Anda dibuka di tempat lain, masukkan kata sandi Anda saat ini untuk mengakhiri semua sesi lainnya.
                    </p>
                    <div x-data="{ show: false }">
                        <label for="logout_other_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
                        <div class="relative">
                            <input
                                wire:model="logout_other_password"
                                :type="show ? 'text' : 'password'"
                                id="logout_other_password"
                                autocomplete="current-password"
                                required
                                placeholder="Kata sandi saat ini"
                                class="block w-full rounded-lg border border-slate-200 pl-3.5 sm:pl-4 pr-11 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('logout_other_password') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                            >
                            <button
                                type="button"
                                @click="show = !show"
                                class="absolute inset-y-0 right-0 w-10 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            >
                                <span x-show="!show" class="inline-flex"><i data-lucide="eye" class="w-4 h-4"></i></span>
                                <span x-show="show" x-cloak class="inline-flex"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                            </button>
                        </div>
                        @error('logout_other_password')
                            <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-button
                        type="submit"
                        variant="danger"
                        class="w-full"
                        loading="logoutOtherDevices"
                        icon="shield-alert"
                    >
                        Keluarkan Perangkat Lain
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>

    <!-- Modal Ubah Foto Profil (Crop 1:1) -->
    @if ($showAvatarModal)
        <x-modal
            wire:key="modal-user-avatar"
            close="$wire.set('showAvatarModal', false)"
            title="Ubah Foto Profil"
            subtitle="Atur posisi & zoom untuk pratinjau rasio 1:1"
            maxWidth="md"
            x-data="{
                src: null,
                imgW: 0,
                imgH: 0,
                box: 256,
                zoom: 1,
                offsetX: 0,
                offsetY: 0,
                dragging: false,
                startX: 0,
                startY: 0,
                saving: false,
                localError: '',
                get baseScale() {
                    if (!this.imgW || !this.imgH) return 1;
                    return Math.max(this.box / this.imgW, this.box / this.imgH);
                },
                get scale() {
                    return this.baseScale * this.zoom;
                },
                clampOffsets() {
                    const dispW = this.imgW * this.scale;
                    const dispH = this.imgH * this.scale;
                    const maxX = Math.max(0, (dispW - this.box) / 2);
                    const maxY = Math.max(0, (dispH - this.box) / 2);
                    this.offsetX = Math.max(-maxX, Math.min(maxX, this.offsetX));
                    this.offsetY = Math.max(-maxY, Math.min(maxY, this.offsetY));
                },
                onFileChange(e) {
                    const file = e.target.files && e.target.files[0];
                    if (!file) return;
                    if (!file.type.startsWith('image/')) {
                        this.localError = 'File harus berupa gambar (PNG, JPG, atau WebP).';
                        return;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        this.localError = 'Ukuran file terlalu besar (maksimal 5MB sebelum crop).';
                        return;
                    }
                    this.localError = '';
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        const img = new Image();
                        img.onload = () => {
                            this.imgW = img.naturalWidth;
                            this.imgH = img.naturalHeight;
                            this.zoom = 1;
                            this.offsetX = 0;
                            this.offsetY = 0;
                            this.src = ev.target.result;
                        };
                        img.src = ev.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                startDrag(e) {
                    this.dragging = true;
                    this.startX = e.clientX - this.offsetX;
                    this.startY = e.clientY - this.offsetY;
                    e.currentTarget.setPointerCapture(e.pointerId);
                },
                onDrag(e) {
                    if (!this.dragging) return;
                    this.offsetX = e.clientX - this.startX;
                    this.offsetY = e.clientY - this.startY;
                    this.clampOffsets();
                },
                endDrag() {
                    this.dragging = false;
                },
                resetCrop() {
                    this.src = null;
                    this.zoom = 1;
                    this.offsetX = 0;
                    this.offsetY = 0;
                    this.localError = '';
                    if ($refs.avatarFileInput) $refs.avatarFileInput.value = '';
                },
                async saveCrop() {
                    if (!this.src || this.saving) return;
                    this.saving = true;
                    this.localError = '';
                    try {
                        const img = new Image();
                        await new Promise((resolve, reject) => {
                            img.onload = resolve;
                            img.onerror = reject;
                            img.src = this.src;
                        });
                        const outSize = 512;
                        const canvas = document.createElement('canvas');
                        canvas.width = outSize;
                        canvas.height = outSize;
                        const ctx = canvas.getContext('2d');
                        const dispW = this.imgW * this.scale;
                        const dispH = this.imgH * this.scale;
                        const ratio = outSize / this.box;
                        const drawW = dispW * ratio;
                        const drawH = dispH * ratio;
                        const drawX = (outSize - drawW) / 2 + (this.offsetX * ratio);
                        const drawY = (outSize - drawH) / 2 + (this.offsetY * ratio);
                        ctx.drawImage(img, drawX, drawY, drawW, drawH);
                        const dataUrl = canvas.toDataURL('image/png');
                        await $wire.saveCroppedAvatar(dataUrl);
                    } catch (err) {
                        this.localError = 'Gagal memproses gambar. Silakan coba lagi.';
                    } finally {
                        this.saving = false;
                    }
                }
            }"
        >
            <input
                x-ref="avatarFileInput"
                type="file"
                id="avatar_modal_upload"
                accept="image/png,image/jpeg,image/webp"
                @change="onFileChange($event)"
                class="sr-only"
            >

            <!-- Mode 1: Pilih dari Galeri -->
            <div x-show="!src" class="space-y-4">
                <label
                    for="avatar_modal_upload"
                    class="relative flex flex-col items-center justify-center gap-2 h-48 w-full rounded-lg border-2 border-dashed border-slate-200 hover:border-primary-400 hover:bg-slate-50/70 transition-colors cursor-pointer overflow-hidden"
                >
                    @if ($current_avatar_path)
                        <img src="{{ asset('storage/' . $current_avatar_path) }}" alt="Foto Profil" class="w-24 h-24 rounded-full object-cover bg-white">
                        <span class="text-xs font-medium text-slate-600">Pilih dari Galeri untuk Mengganti</span>
                    @else
                        <i data-lucide="image" class="w-10 h-10 text-slate-400"></i>
                        <span class="text-sm font-medium text-slate-700">Pilih dari Galeri</span>
                    @endif
                </label>

                @if ($current_avatar_path)
                    <button
                        type="button"
                        wire:click="removeAvatar"
                        wire:loading.attr="disabled"
                        wire:target="removeAvatar"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-rose-600 hover:text-rose-700 cursor-pointer disabled:opacity-50"
                    >
                        <span wire:loading wire:target="removeAvatar">
                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                        </span>
                        <i data-lucide="trash-2" wire:loading.remove wire:target="removeAvatar" class="w-4 h-4"></i>
                        <span>Hapus Foto Profil</span>
                    </button>
                @endif
            </div>

            <!-- Mode 2: Interactive 1:1 Cropper -->
            <div x-show="src" x-cloak class="space-y-4">
                <div class="flex flex-col items-center gap-2">
                    <div
                        @pointerdown="startDrag($event)"
                        @pointermove="onDrag($event)"
                        @pointerup="endDrag()"
                        @pointercancel="endDrag()"
                        class="relative w-64 h-64 rounded-full overflow-hidden border-2 border-primary-500 bg-slate-100 select-none touch-none cursor-grab active:cursor-grabbing"
                    >
                        <img
                            :src="src"
                            alt="Crop Preview"
                            draggable="false"
                            class="max-w-none pointer-events-none select-none absolute left-1/2 top-1/2"
                            :style="'width:' + (imgW * scale) + 'px;height:' + (imgH * scale) + 'px;transform:translate(calc(-50% + ' + offsetX + 'px), calc(-50% + ' + offsetY + 'px));'"
                        >
                        <!-- Grid Guide -->
                        <div class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3">
                            <div class="border-r border-b border-white/40"></div>
                            <div class="border-r border-b border-white/40"></div>
                            <div class="border-b border-white/40"></div>
                            <div class="border-r border-b border-white/40"></div>
                            <div class="border-r border-b border-white/40"></div>
                            <div class="border-b border-white/40"></div>
                            <div class="border-r border-white/40"></div>
                            <div class="border-r border-white/40"></div>
                            <div></div>
                        </div>
                    </div>
                    <span class="text-2xs text-slate-400">Geser gambar & atur zoom untuk memposisikan crop 1:1</span>
                </div>

                <!-- Zoom Slider -->
                <div class="flex items-center gap-3">
                    <span class="text-xs font-medium text-slate-500 shrink-0">Zoom</span>
                    <input
                        type="range"
                        min="1"
                        max="3"
                        step="0.05"
                        x-model.number="zoom"
                        @input="clampOffsets()"
                        class="flex-1 accent-primary-600 cursor-pointer"
                    >
                    <span class="text-xs font-semibold text-slate-700 w-10 text-right tabular-nums" x-text="zoom.toFixed(1) + 'x'"></span>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                    <x-button type="button" variant="outline" size="sm" @click="resetCrop()">
                        Ganti Gambar
                    </x-button>
                    <button
                        type="button"
                        @click="saveCrop()"
                        :disabled="saving"
                        class="h-10 px-4 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                    >
                        <svg x-show="saving" x-cloak class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Foto (1:1)'">Simpan Foto (1:1)</span>
                    </button>
                </div>
            </div>

            <p x-show="localError" x-cloak class="text-xs text-rose-600 font-medium" x-text="localError"></p>
            @error('avatar')
                <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
            @enderror
        </x-modal>
    @endif
</div>

