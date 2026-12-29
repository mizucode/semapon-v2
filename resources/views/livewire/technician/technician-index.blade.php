<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <a
                href="{{ route('menu') }}"
                wire:navigate
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
                aria-label="Kembali ke Menu"
            >
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Manajemen Teknisi & Komisi</h1>
        </div>
        <div class="hidden lg:flex items-center gap-2.5 shrink-0">
            <x-button
                type="button"
                variant="primary"
                icon="plus"
                wire:click="openCreateModal"
            >
                Tambah Teknisi
            </x-button>
        </div>
    </div>

    <!-- Floating Action Button (Mobile) -->
    <button
        type="button"
        wire:click="openCreateModal"
        class="lg:hidden fixed bottom-20 right-4 z-40 inline-flex items-center justify-center w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full shadow-lg shadow-primary-600/30 active:scale-95 transition-all cursor-pointer"
        aria-label="Tambah Teknisi"
        title="Tambah Teknisi"
    >
        <i data-lucide="plus" class="w-6 h-6"></i>
    </button>

    <!-- Quota & Performance Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-5 tabular-nums">
        <x-stat-card
            label="Kuota Teknisi Toko"
            :value="$activeCount . ' / ' . $limit"
            :description="$canAdd ? 'Sisa slot: ' . ($limit - $activeCount) . ' teknisi' : 'Batas paket tercapai'"
        />

        <x-stat-card
            label="Total Pekerjaan Selesai"
            :value="number_format($totalJobsCompleted) . ' Unit'"
            description="Oleh seluruh tim teknisi"
        />

        <x-stat-card
            label="Total Komisi Terakumulasi"
            :value="'Rp ' . number_format($totalCommissionEarned, 0, ',', '.')"
            description="Siap dicairkan / dibayarkan"
            class="col-span-2 sm:col-span-1"
        />
    </div>

    <!-- Status Filter Buttons -->
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
        <x-button
            type="button"
            size="sm"
            :variant="$statusFilter === 'all' ? 'primary' : 'outline'"
            wire:click="$set('statusFilter', 'all')"
        >
            <span class="inline-flex items-center gap-1.5">
                <span>Semua</span>
                <span class="px-1.5 py-0.5 text-[11px] rounded-md tabular-nums {{ $statusFilter === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $allCount }}</span>
            </span>
        </x-button>

        <x-button
            type="button"
            size="sm"
            :variant="$statusFilter === 'active' ? 'success' : 'outline'"
            wire:click="$set('statusFilter', 'active')"
        >
            <span class="inline-flex items-center gap-1.5">
                <span>Aktif</span>
                <span class="px-1.5 py-0.5 text-[11px] rounded-md tabular-nums {{ $statusFilter === 'active' ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-700' }}">{{ $activeFilterCount }}</span>
            </span>
        </x-button>

        <x-button
            type="button"
            size="sm"
            :variant="$statusFilter === 'inactive' ? 'secondary' : 'outline'"
            wire:click="$set('statusFilter', 'inactive')"
            class="{{ $statusFilter === 'inactive' ? 'bg-slate-700! hover:bg-slate-800! text-white!' : '' }}"
        >
            <span class="inline-flex items-center gap-1.5">
                <span>Nonaktif</span>
                <span class="px-1.5 py-0.5 text-[11px] rounded-md tabular-nums {{ $statusFilter === 'inactive' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $inactiveFilterCount }}</span>
            </span>
        </x-button>
    </div>

    <!-- Technicians List -->
    @if($technicians->isEmpty())
        @if($allCount > 0)
            <x-empty-state
                icon="users"
                :title="$statusFilter === 'active' ? 'Tidak ada teknisi aktif' : 'Tidak ada teknisi nonaktif'"
                :description="$statusFilter === 'active' ? 'Semua teknisi saat ini berstatus nonaktif.' : 'Semua teknisi saat ini berstatus aktif.'"
                actionLabel="Tampilkan Semua Teknisi"
                actionClick="$wire.set('statusFilter', 'all')"
            />
        @else
            <x-empty-state
                icon="wrench"
                title="Belum ada teknisi terdaftar"
                description="Tambahkan akun teknisi pertama Anda untuk membagi dan menugaskan pekerjaan servis HP."
                actionLabel="Tambah Teknisi Sekarang"
                actionClick="$wire.openCreateModal()"
            />
        @endif
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($technicians as $tech)
                @php
                    $formattedRate = rtrim(rtrim(number_format((float) $tech->commission_rate, 2, ',', '.'), '0'), ',');
                @endphp
                <x-card wire:key="tech-card-{{ $tech->id }}">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-primary-50 text-primary-700 font-semibold flex items-center justify-center text-sm shrink-0">
                                    {{ strtoupper(substr($tech->user->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <x-tooltip :text="$tech->user->name">
                                        <h3 class="font-semibold text-sm text-slate-900 truncate">{{ $tech->user->name }}</h3>
                                    </x-tooltip>
                                    @if($tech->user->phone)
                                        <p class="text-xs text-slate-500 truncate mt-0.5 tabular-nums">{{ $tech->user->phone }}</p>
                                    @elseif($tech->user->email)
                                        <p class="text-xs text-slate-500 truncate mt-0.5">{{ $tech->user->email }}</p>
                                    @endif
                                </div>
                            </div>
                            <x-badge :variant="$tech->isActive() ? 'success' : 'slate'" size="sm" class="shrink-0">
                                {{ $tech->isActive() ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </div>

                        <div class="p-3.5 bg-slate-50/80 rounded-xl border border-slate-100 space-y-2 text-xs tabular-nums">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Sistem Kerja</span>
                                @if($tech->isSalaried())
                                    <span class="font-medium text-slate-800">Karyawan (Gaji)</span>
                                @elseif($tech->commission_type === 'percentage')
                                    <span class="font-medium text-slate-800">Komisi · {{ $formattedRate }}% Jasa</span>
                                @elseif($tech->commission_type === 'fixed')
                                    <span class="font-medium text-slate-800">Komisi · Rp {{ number_format($tech->commission_rate, 0, ',', '.') }}/Unit</span>
                                @else
                                    <span class="font-medium text-slate-800">Komisi · {{ $formattedRate }}% Laba</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Selesai Dikerjakan</span>
                                <span class="font-medium text-slate-800">{{ $tech->total_jobs_completed }} Unit</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2">
                        <x-button
                            type="button"
                            variant="outline"
                            icon="key-round"
                            wire:click="openResetPasswordModal('{{ $tech->id }}')"
                            class="w-full"
                        >
                            Reset Sandi
                        </x-button>
                        <x-button
                            type="button"
                            variant="primary"
                            icon="edit-3"
                            wire:click="editTechnician('{{ $tech->id }}')"
                            class="w-full"
                        >
                            Edit
                        </x-button>
                    </div>
                </x-card>
            @endforeach
        </div>
    @endif

    <!-- Create Technician Modal -->
    <div
        x-data
        x-show="$wire.showCreateModal"
        x-cloak
        @keydown.escape.window="$wire.showCreateModal = false"
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showCreateModal = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-2xl border border-slate-200 space-y-4 sm:space-y-5">
                <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900">Tambah Akun Teknisi Baru</h3>
                    <button
                        type="button"
                        @click="$wire.showCreateModal = false"
                        aria-label="Tutup modal"
                        class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form wire:submit="createTechnician" class="space-y-4">
                    @error('general')
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">{{ $message }}</div>
                    @enderror

                    <div>
                        <label for="t_name" class="block text-sm font-semibold text-slate-800 mb-2">
                            Nama Teknisi <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="name"
                            type="text"
                            id="t_name"
                            required
                            placeholder="Contoh: Rian Hidayat"
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="t_email" class="block text-sm font-semibold text-slate-800 mb-2">
                                Email Login <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="email"
                                type="email"
                                id="t_email"
                                required
                                placeholder="teknisi@email.com"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('email') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="t_phone" class="block text-sm font-semibold text-slate-800 mb-2">
                                No. WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="phone"
                                type="tel"
                                id="t_phone"
                                required
                                placeholder="081234567890"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('phone') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="t_password" class="block text-sm font-semibold text-slate-800 mb-2">
                            Kata Sandi Akun <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="password"
                            type="password"
                            id="t_password"
                            required
                            placeholder="Minimal 8 karakter"
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('password') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">
                            Status / Sistem Kerja <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                wire:click="$set('employment_type', 'salary')"
                                class="p-3.5 rounded-xl border text-left transition-all cursor-pointer {{ $employment_type === 'salary' ? 'border-primary-500 bg-primary-50/60 ring-2 ring-primary-500/15' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold {{ $employment_type === 'salary' ? 'text-primary-700' : 'text-slate-800' }}">Karyawan</span>
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center {{ $employment_type === 'salary' ? 'border-primary-600 bg-primary-600' : 'border-slate-300' }}">
                                        @if($employment_type === 'salary')
                                            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        @endif
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 leading-snug">Sistem gaji tetap, tanpa komisi servis.</p>
                            </button>

                            <button
                                type="button"
                                wire:click="$set('employment_type', 'commission')"
                                class="p-3.5 rounded-xl border text-left transition-all cursor-pointer {{ $employment_type === 'commission' ? 'border-primary-500 bg-primary-50/60 ring-2 ring-primary-500/15' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold {{ $employment_type === 'commission' ? 'text-primary-700' : 'text-slate-800' }}">Komisi</span>
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center {{ $employment_type === 'commission' ? 'border-primary-600 bg-primary-600' : 'border-slate-300' }}">
                                        @if($employment_type === 'commission')
                                            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        @endif
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 leading-snug">Bagi hasil / komisi per unit selesai.</p>
                            </button>
                        </div>
                        @error('employment_type') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if($employment_type === 'commission')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                            <div>
                                <label for="t_comm_type" class="block text-sm font-semibold text-slate-800 mb-2">
                                    Model Komisi <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    wire:model.live="commission_type"
                                    id="t_comm_type"
                                    class="block w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    <option value="percentage">Persentase (%) Jasa</option>
                                    <option value="fixed">Nominal Tetap (Rp)</option>
                                    <option value="profit_split">Bagi Hasil Laba (%)</option>
                                </select>
                                @error('commission_type') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="t_comm_rate" class="block text-sm font-semibold text-slate-800 mb-2">
                                    {{ $commission_type === 'fixed' ? 'Nominal Komisi (Rp)' : 'Persentase Komisi (%)' }} <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    wire:model="commission_rate"
                                    type="number"
                                    step="any"
                                    min="0"
                                    id="t_comm_rate"
                                    required
                                    class="block w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('commission_rate') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showCreateModal = false" class="w-full sm:w-auto">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="createTechnician" class="w-full sm:w-auto">
                            Simpan & Buat Akun
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Technician Modal -->
    <div
        x-data
        x-show="$wire.showEditModal"
        x-cloak
        @keydown.escape.window="$wire.showEditModal = false"
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showEditModal = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-2xl border border-slate-200 space-y-4 sm:space-y-5">
                <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900">Ubah Data Teknisi</h3>
                    <button
                        type="button"
                        @click="$wire.showEditModal = false"
                        aria-label="Tutup modal"
                        class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form wire:submit="updateTechnician" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="et_name" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nama Teknisi <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="name"
                                type="text"
                                id="et_name"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="et_phone" class="block text-sm font-semibold text-slate-800 mb-2">
                                No. WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="phone"
                                type="tel"
                                id="et_phone"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('phone') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800">Status Teknisi</label>
                            <p class="text-xs text-slate-500 mt-0.5">Nonaktifkan jika teknisi sudah tidak aktif bekerja.</p>
                        </div>
                        <div class="grid grid-cols-2 sm:inline-flex rounded-lg border border-slate-200 bg-white p-1 gap-1 shrink-0">
                            <x-button
                                type="button"
                                size="sm"
                                :variant="$membership_status === 'active' ? 'success' : 'ghost'"
                                wire:click="$set('membership_status', 'active')"
                                class="w-full sm:w-auto"
                            >
                                Aktif
                            </x-button>
                            <x-button
                                type="button"
                                size="sm"
                                :variant="$membership_status === 'inactive' ? 'danger' : 'ghost'"
                                wire:click="$set('membership_status', 'inactive')"
                                class="w-full sm:w-auto"
                            >
                                Nonaktif
                            </x-button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">
                            Status / Sistem Kerja <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                wire:click="$set('employment_type', 'salary')"
                                class="p-3.5 rounded-xl border text-left transition-all cursor-pointer {{ $employment_type === 'salary' ? 'border-primary-500 bg-primary-50/60 ring-2 ring-primary-500/15' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold {{ $employment_type === 'salary' ? 'text-primary-700' : 'text-slate-800' }}">Karyawan</span>
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center {{ $employment_type === 'salary' ? 'border-primary-600 bg-primary-600' : 'border-slate-300' }}">
                                        @if($employment_type === 'salary')
                                            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        @endif
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 leading-snug">Sistem gaji tetap, tanpa komisi servis.</p>
                            </button>

                            <button
                                type="button"
                                wire:click="$set('employment_type', 'commission')"
                                class="p-3.5 rounded-xl border text-left transition-all cursor-pointer {{ $employment_type === 'commission' ? 'border-primary-500 bg-primary-50/60 ring-2 ring-primary-500/15' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold {{ $employment_type === 'commission' ? 'text-primary-700' : 'text-slate-800' }}">Komisi</span>
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center {{ $employment_type === 'commission' ? 'border-primary-600 bg-primary-600' : 'border-slate-300' }}">
                                        @if($employment_type === 'commission')
                                            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        @endif
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 leading-snug">Bagi hasil / komisi per unit selesai.</p>
                            </button>
                        </div>
                        @error('employment_type') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if($employment_type === 'commission')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                            <div>
                                <label for="et_comm_type" class="block text-sm font-semibold text-slate-800 mb-2">
                                    Model Komisi <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    wire:model.live="commission_type"
                                    id="et_comm_type"
                                    class="block w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    <option value="percentage">Persentase (%) Jasa</option>
                                    <option value="fixed">Nominal Tetap (Rp)</option>
                                    <option value="profit_split">Bagi Hasil Laba (%)</option>
                                </select>
                                @error('commission_type') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="et_comm_rate" class="block text-sm font-semibold text-slate-800 mb-2">
                                    {{ $commission_type === 'fixed' ? 'Nominal Komisi (Rp)' : 'Persentase Komisi (%)' }} <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    wire:model="commission_rate"
                                    type="number"
                                    step="any"
                                    min="0"
                                    id="et_comm_rate"
                                    required
                                    class="block w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('commission_rate') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        <label class="block text-sm font-semibold text-slate-800">Hak Akses Menu Teknisi</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach(\App\Models\TechnicianProfile::AVAILABLE_MENUS as $menuKey => $menuLabel)
                                <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input
                                        type="checkbox"
                                        wire:model="menu_permissions"
                                        value="{{ $menuKey }}"
                                        class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500/20"
                                    >
                                    <span class="text-xs font-medium text-slate-800">{{ $menuLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('menu_permissions') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showEditModal = false" class="w-full sm:w-auto">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="updateTechnician" class="w-full sm:w-auto">
                            Simpan Perubahan
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div
        x-data
        x-show="$wire.showResetPasswordModal"
        x-cloak
        @keydown.escape.window="$wire.showResetPasswordModal = false"
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showResetPasswordModal = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-lg border border-slate-200 space-y-4 sm:space-y-5">
                <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900">Reset Kata Sandi Teknisi</h3>
                    <button
                        type="button"
                        @click="$wire.showResetPasswordModal = false"
                        aria-label="Tutup modal"
                        class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form wire:submit="resetPassword" class="space-y-4">
                    <div>
                        <label for="rt_password" class="block text-sm font-semibold text-slate-800 mb-2">
                            Kata Sandi Baru <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="new_password"
                            type="password"
                            id="rt_password"
                            required
                            placeholder="Minimal 8 karakter"
                            class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('new_password') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showResetPasswordModal = false" class="w-full sm:w-auto">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="resetPassword" class="w-full sm:w-auto">
                            Reset Kata Sandi
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
