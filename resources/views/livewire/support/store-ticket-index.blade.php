<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Tiket Bantuan SEMAPON</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Ajukan pertanyaan atau kendala kepada tim dukungan platform.</p>
        </div>
        <x-button variant="primary" size="sm" icon="plus" wire:click="openCreateModal">
            Buat Tiket Baru
        </x-button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden divide-y divide-slate-100">
        @forelse ($tickets as $ticket)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-slate-700">{{ $ticket->ticket_number }}</span>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase bg-slate-100 text-slate-700">{{ $ticket->status }}</span>
                    </div>
                    <p class="font-bold text-slate-900 text-sm truncate">{{ $ticket->subject }}</p>
                    <p class="text-2xs text-slate-400">{{ $ticket->created_at?->diffForHumans() }}</p>
                </div>
                <x-button size="sm" variant="outline" icon="message-square" wire:click="openTicket('{{ $ticket->id }}')">
                    Lihat Percakapan
                </x-button>
            </div>
        @empty
            <div class="py-12 px-4 text-center text-xs text-slate-400">
                Belum ada tiket bantuan untuk toko Anda.
            </div>
        @endforelse
    </div>

    @if ($tickets->hasPages())
        <div>{{ $tickets->links() }}</div>
    @endif

    @if ($showCreateModal)
        <x-modal title="Buat Tiket Bantuan" maxWidth="lg" submit="createTicket" close="$wire.closeCreateModal()">
            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Subjek</label>
                    <input type="text" wire:model="subject" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('subject') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kategori</label>
                        <select wire:model="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="technical">Teknis</option>
                            <option value="billing">Billing & Pembayaran</option>
                            <option value="account">Akun</option>
                            <option value="feature">Permintaan Fitur</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Prioritas</label>
                        <select wire:model="priority" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="low">Rendah</option>
                            <option value="normal">Normal</option>
                            <option value="high">Tinggi</option>
                            <option value="urgent">Mendesak</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pesan</label>
                    <textarea wire:model="message" rows="4" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                    @error('message') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Lampiran (Opsional)</label>
                    <input type="file" wire:model="attachment" class="w-full text-xs text-slate-600" />
                </div>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeCreateModal">Batal</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="createTicket">Kirim Tiket</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($showDetailModal && $selectedTicket)
        <x-modal title="{{ $selectedTicket->ticket_number }} — {{ $selectedTicket->subject }}" maxWidth="2xl" submit="sendReply" close="$wire.closeDetailModal()">
            <div class="space-y-3 text-xs">
                <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    @foreach ($selectedTicket->messages as $msg)
                        <div class="p-3 rounded-xl {{ $msg->is_staff_reply ? 'bg-primary-50 border border-primary-100 mr-6' : 'bg-slate-50 border border-slate-200/70 ml-6' }}">
                            <div class="flex justify-between text-2xs text-slate-500 mb-1">
                                <strong class="text-slate-800">{{ $msg->is_staff_reply ? 'Tim SEMAPON' : ($msg->user?->name ?? 'Anda') }}</strong>
                                <span>{{ $msg->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </div>
                            <p class="text-slate-800 whitespace-pre-line">{{ $msg->message }}</p>
                            @if ($msg->attachment_path)
                                <a href="{{ route('documents.ticket', $msg->id) }}" class="text-primary-600">Unduh lampiran</a>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Balas</label>
                    <textarea wire:model="replyMessage" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                    @error('replyMessage') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeDetailModal">Tutup</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="sendReply">Kirim Balasan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
