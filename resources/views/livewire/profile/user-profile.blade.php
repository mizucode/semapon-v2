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
            <x-card rounded="rounded-lg" title="Informasi Akun">
                <form wire:submit="updateProfile" class="space-y-4">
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
                                autocomplete="email"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('email') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                            >
                            @error('email')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">No. WhatsApp / HP</label>
                            <input
                                wire:model="phone"
                                type="tel"
                                inputmode="tel"
                                id="phone"
                                autocomplete="tel"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('phone') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                            >
                            @error('phone')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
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
            </x-card>

            <!-- 2. Ubah Kata Sandi -->
            <x-card rounded="rounded-lg" title="Ubah Kata Sandi">
                <form wire:submit="updatePassword" class="space-y-4">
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
                            Perbarui Kata Sandi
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
</div>

