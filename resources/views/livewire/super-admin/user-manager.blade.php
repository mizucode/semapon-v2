<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Kelola Pengguna</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Cari akun pengguna lintas toko, pantau keanggotaan, verifikasi email, login terakhir, serta kelola keamanan akun.</p>
    </div>

    <!-- Filters -->
    <x-card rounded="rounded-2xl">
        <div class="flex flex-col lg:flex-row gap-2.5 sm:gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, email, atau nomor HP..."
                    class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
                <span wire:loading wire:target="search,storeFilter,roleFilter,statusFilter" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <select
                    wire:model.live="storeFilter"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Toko</option>
                    @foreach ($stores as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="roleFilter"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Role</option>
                    <option value="owner">Owner</option>
                    <option value="admin">Admin</option>
                    <option value="technician">Teknisi</option>
                    <option value="super_admin">Super Admin</option>
                </select>

                <select
                    wire:model.live="statusFilter"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="pending_email">Menunggu verifikasi email</option>
                    <option value="suspended">Dinonaktifkan</option>
                </select>
            </div>
        </div>
    </x-card>

    <!-- Users Table & Mobile Cards -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Desktop Table -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Keanggotaan Toko</th>
                        <th class="py-3 px-4 text-center">Verifikasi</th>
                        <th class="py-3 px-4">Login & Sesi</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi Keamanan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $activeSessions = (int) ($sessionCounts[$user->id] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block">{{ $user->name }}</span>
                                <span class="text-2xs text-slate-500 block">{{ $user->email }}</span>
                                @if ($user->phone)
                                    <span class="text-2xs text-slate-400">{{ $user->display_phone }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                @if ($user->memberships->isEmpty())
                                    <span class="text-2xs text-slate-400">Belum terhubung ke toko</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($user->memberships as $m)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs bg-slate-100 text-slate-700">
                                                <span class="font-semibold">{{ $m->store?->name ?? 'Toko' }}</span>
                                                <span class="text-slate-400">({{ $m->role }})</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($user->email_verified_at)
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-semibold bg-emerald-100 text-emerald-700">Terverifikasi</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-semibold bg-amber-100 text-amber-700">Belum Verifikasi</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600 tabular-nums">
                                <span class="block">{{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y H:i') : 'Belum tercatat' }}</span>
                                <span class="text-2xs text-slate-400">{{ $activeSessions }} sesi aktif</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($user->status === 'active')
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                @elseif ($user->status === 'pending_email')
                                    <span class="text-xs font-medium text-amber-700">Menunggu verifikasi email</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-700">Dinonaktifkan</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-button
                                        size="sm"
                                        variant="outline"
                                        icon="key-round"
                                        wire:click="sendPasswordReset('{{ $user->id }}')"
                                        wire:confirm="Kirim tautan reset password ke email {{ $user->email }}?"
                                        loading="sendPasswordReset('{{ $user->id }}')"
                                    >
                                        Reset
                                    </x-button>
                                    <x-button
                                        size="sm"
                                        variant="outline"
                                        icon="log-out"
                                        wire:click="revokeSessions('{{ $user->id }}')"
                                        wire:confirm="Cabut seluruh sesi aktif untuk {{ $user->name }}? Pengguna harus login ulang."
                                        loading="revokeSessions('{{ $user->id }}')"
                                    >
                                        Cabut Sesi
                                    </x-button>
                                    @if ($user->id !== auth()->id() && $user->status !== 'pending_email')
                                        @if ($user->status === 'active')
                                            <x-button size="sm" variant="danger" icon="user-x" wire:click="openStatusModal('{{ $user->id }}', 'suspend')">
                                                Nonaktifkan
                                            </x-button>
                                        @else
                                            <x-button size="sm" variant="success" icon="user-check" wire:click="openStatusModal('{{ $user->id }}', 'reactivate')">
                                                Aktifkan
                                            </x-button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-xs text-slate-400">
                                Tidak ada pengguna yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse ($users as $user)
                @php
                    $activeSessions = (int) ($sessionCounts[$user->id] ?? 0);
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $user->name }}</p>
                            <p class="text-2xs text-slate-500 truncate">{{ $user->email }}</p>
                        </div>
                        @if ($user->status === 'active')
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700 shrink-0">Aktif</span>
                        @elseif ($user->status === 'pending_email')
                            <span class="text-xs font-medium text-amber-700">Menunggu verifikasi email</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-700 shrink-0">Dinonaktifkan</span>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-1">
                        @foreach ($user->memberships as $m)
                            <span class="px-2 py-0.5 rounded-md text-2xs bg-slate-100 text-slate-700">
                                {{ $m->store?->name ?? 'Toko' }} ({{ $m->role }})
                            </span>
                        @endforeach
                        @if ($user->email_verified_at)
                            <span class="px-2 py-0.5 rounded-md text-2xs bg-emerald-50 text-emerald-700">Email Terverifikasi</span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-2xs bg-amber-50 text-amber-700">Belum Verifikasi</span>
                        @endif
                    </div>

                    <p class="text-2xs text-slate-500 tabular-nums">
                        Login terakhir: {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y H:i') : 'Belum tercatat' }} · {{ $activeSessions }} sesi aktif
                    </p>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <x-button
                            size="sm"
                            variant="outline"
                            icon="key-round"
                            wire:click="sendPasswordReset('{{ $user->id }}')"
                            wire:confirm="Kirim tautan reset password ke email {{ $user->email }}?"
                            loading="sendPasswordReset('{{ $user->id }}')"
                            class="w-full"
                        >
                            Reset
                        </x-button>
                        <x-button
                            size="sm"
                            variant="outline"
                            icon="log-out"
                            wire:click="revokeSessions('{{ $user->id }}')"
                            wire:confirm="Cabut seluruh sesi aktif untuk {{ $user->name }}?"
                            loading="revokeSessions('{{ $user->id }}')"
                            class="w-full"
                        >
                            Cabut Sesi
                        </x-button>
                        @if ($user->id !== auth()->id() && $user->status !== 'pending_email')
                            @if ($user->status === 'active')
                                <x-button size="sm" variant="danger" icon="user-x" wire:click="openStatusModal('{{ $user->id }}', 'suspend')" class="col-span-2 sm:col-span-1 w-full">
                                    Nonaktifkan
                                </x-button>
                            @else
                                <x-button size="sm" variant="success" icon="user-check" wire:click="openStatusModal('{{ $user->id }}', 'reactivate')" class="col-span-2 sm:col-span-1 w-full">
                                    Aktifkan
                                </x-button>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-xs text-slate-400">
                    Tidak ada pengguna yang cocok dengan filter.
                </div>
            @endforelse
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- User Status Confirmation Modal -->
    @if ($showStatusModal && $statusTargetUser)
        <x-modal
            title="{{ $statusAction === 'reactivate' ? 'Aktifkan Akun Pengguna' : 'Nonaktifkan Akun Pengguna' }}"
            subtitle="{{ $statusTargetUser->name }} ({{ $statusTargetUser->email }})"
            maxWidth="md"
            submit="confirmStatusChange"
            close="$wire.closeStatusModal()"
        >
            <div class="space-y-3 text-xs">
                @if ($statusAction === 'suspend')
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800">
                        Akun ini akan dinonaktifkan dan seluruh sesi login aktifnya akan langsung dicabut.
                    </div>
                @else
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                        Akun ini akan diaktifkan kembali sehingga dapat login ke sistem.
                    </div>
                @endif

                <div>
                    <label for="user-status-reason" class="block font-semibold text-slate-700 mb-1">
                        Alasan {{ $statusAction === 'suspend' ? '(Wajib)' : '(Opsional)' }}
                    </label>
                    <textarea
                        id="user-status-reason"
                        wire:model="statusReason"
                        rows="3"
                        placeholder="Tuliskan alasan tindakan ini untuk dicatat di Log Aktivitas..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                    ></textarea>
                    @error('statusReason')
                        <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeStatusModal">Batal</x-button>
                <x-button
                    type="submit"
                    :variant="$statusAction === 'reactivate' ? 'success' : 'danger'"
                    size="sm"
                    loading="confirmStatusChange"
                >
                    {{ $statusAction === 'reactivate' ? 'Ya, Aktifkan Akun' : 'Ya, Nonaktifkan Akun' }}
                </x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
