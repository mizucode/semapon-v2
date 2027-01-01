<div class="space-y-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Tiket Bantuan</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola pertanyaan, kendala teknis, dan permintaan bantuan dari seluruh toko pelanggan.</p>
    </div>

    <x-card rounded="rounded-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor tiket, subjek, toko..." class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:border-primary-500 focus:outline-hidden" />
            </div>
            <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700">
                <option value="">Semua Status</option>
                <option value="open">Terbuka (Open)</option>
                <option value="in_progress">Diproses</option>
                <option value="resolved">Selesai</option>
                <option value="closed">Ditutup</option>
            </select>
            <select wire:model.live="priorityFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700">
                <option value="">Semua Prioritas</option>
                <option value="low">Low</option>
                <option value="normal">Normal</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
            <select wire:model.live="storeFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700">
                <option value="">Semua Toko</option>
                @foreach ($stores as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
    </x-card>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden divide-y divide-slate-100">
        @forelse ($tickets as $ticket)
            @php
                $statusClass = match ($ticket->status) {
                    'open' => 'bg-amber-100 text-amber-700',
                    'in_progress' => 'bg-sky-100 text-sky-700',
                    'resolved' => 'bg-emerald-100 text-emerald-700',
                    default => 'bg-slate-200 text-slate-700',
                };
            @endphp
            <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-slate-50/50">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-slate-700">{{ $ticket->ticket_number }}</span>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase {{ $statusClass }}">{{ $ticket->status }}</span>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-600 uppercase">{{ $ticket->priority }}</span>
                    </div>
                    <p class="font-bold text-slate-900 text-sm truncate">{{ $ticket->subject }}</p>
                    <p class="text-2xs text-slate-500">
                        {{ $ticket->store?->name ?? '-' }} · {{ $ticket->user?->name ?? '-' }} · {{ $ticket->created_at?->diffForHumans() }}
                    </p>
                </div>
                <x-button size="sm" variant="primary" icon="message-square" wire:click="openTicket('{{ $ticket->id }}')">
                    Buka Tiket
                </x-button>
            </div>
        @empty
            <div class="py-12 px-4 text-center text-xs text-slate-400">Belum ada tiket bantuan.</div>
        @endforelse
    </div>

    @if ($tickets->hasPages())
        <div>{{ $tickets->links() }}</div>
    @endif

    @if ($showTicketModal && $selectedTicket)
        <x-modal
            title="{{ $selectedTicket->ticket_number }} — {{ $selectedTicket->subject }}"
            subtitle="{{ $selectedTicket->store?->name }} · Kategori: {{ $selectedTicket->category }} · Prioritas: {{ $selectedTicket->priority }}"
            maxWidth="2xl"
            submit="sendReply"
            close="$wire.closeTicketModal()"
        >
            <div class="space-y-3 text-xs">
                <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    @foreach ($selectedTicket->messages as $msg)
                        <div class="p-3 rounded-xl {{ $msg->is_staff_reply ? 'bg-primary-50 border border-primary-100 ml-6' : 'bg-slate-50 border border-slate-200/70 mr-6' }}">
                            <div class="flex justify-between text-2xs text-slate-500 mb-1">
                                <strong class="text-slate-800">{{ $msg->user?->name ?? 'User' }} {{ $msg->is_staff_reply ? '(Super Admin)' : '' }}</strong>
                                <span>{{ $msg->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </div>
                            <p class="text-slate-800 whitespace-pre-line">{{ $msg->message }}</p>
                            @if ($msg->attachment_path)
                                <a href="{{ route('documents.ticket', $msg->id) }}" target="_blank" class="inline-flex items-center gap-1 text-2xs text-primary-600 font-semibold mt-1.5 hover:underline">
                                    <i data-lucide="paperclip" class="w-3 h-3"></i> Lihat Lampiran
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Ubah Status</label>
                        <select wire:model="newStatus" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Lampiran (Opsional)</label>
                        <input type="file" wire:model="replyAttachment" class="w-full text-xs text-slate-600" />
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Balasan</label>
                    <textarea wire:model="replyMessage" rows="3" placeholder="Tulis balasan untuk toko..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                    @error('replyMessage') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeTicketModal">Tutup</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="sendReply">Kirim Balasan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
