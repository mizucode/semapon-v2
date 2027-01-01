<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pengumuman Platform</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kirim informasi fitur baru atau pemeliharaan ke seluruh toko atau paket tertentu.</p>
        </div>
        <x-button variant="primary" size="sm" icon="megaphone" wire:click="openCreateModal">
            Buat Pengumuman
        </x-button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden divide-y divide-slate-100">
        @forelse ($announcements as $item)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase {{ match ($item->category) {
                            'maintenance' => 'bg-amber-100 text-amber-700',
                            'feature' => 'bg-indigo-100 text-indigo-700',
                            default => 'bg-sky-100 text-sky-700',
                        } }}">{{ $item->category }}</span>
                        <span class="font-bold text-slate-900 text-sm">{{ $item->title }}</span>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600">{{ $item->content }}</p>
                    <p class="text-2xs text-slate-400">
                        Target: {{ $item->target_plan_slug ? 'Paket ' . ucfirst($item->target_plan_slug) : 'Semua Toko' }}
                        · Berakhir: {{ $item->expires_at?->translatedFormat('d M Y') ?? 'Tanpa batas' }}
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <x-button size="sm" variant="outline" icon="pencil" wire:click="editAnnouncement('{{ $item->id }}')">Edit</x-button>
                    <x-button size="sm" variant="secondary" wire:click="toggleActive('{{ $item->id }}')">
                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </x-button>
                </div>
            </div>
        @empty
            <div class="py-12 px-4 text-center text-xs text-slate-400">Belum ada pengumuman platform.</div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div>{{ $announcements->links() }}</div>
    @endif

    @if ($showModal)
        <x-modal title="{{ $editingId ? 'Edit Pengumuman' : 'Buat Pengumuman Baru' }}" maxWidth="lg" submit="saveAnnouncement" close="$wire.closeModal()">
            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Judul</label>
                    <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('title') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kategori</label>
                        <select wire:model="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="info">Informasi</option>
                            <option value="feature">Fitur Baru</option>
                            <option value="maintenance">Pemeliharaan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Paket</label>
                        <select wire:model="target_plan_slug" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="">Semua Toko</option>
                            @foreach ($plans as $p)
                                <option value="{{ $p->slug }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Berakhir Pada</label>
                        <input type="date" wire:model="expires_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Isi Pengumuman</label>
                    <textarea wire:model="content" rows="4" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                    @error('content') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-primary-600" />
                    <span class="font-medium text-slate-700">Publikasikan Aktif</span>
                </label>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="saveAnnouncement">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
