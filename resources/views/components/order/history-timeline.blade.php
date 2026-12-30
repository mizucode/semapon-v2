@props([
    'histories',
    'title' => 'Riwayat & Log Aktivitas',
    'showActor' => true,
    'limit' => 5,
    'emptyText' => 'Belum ada catatan riwayat aktivitas.',
])

@php
    $statusLabels = [
        'received' => 'Menunggu Diagnosa',
        'diagnosing' => 'Sedang Diagnosa',
        'waiting_approval' => 'Tunggu Konfirmasi',
        'in_progress' => 'Dalam Pengerjaan',
        'waiting_parts' => 'Menunggu Sparepart',
        'testing' => 'Pengujian (QC)',
        'ready_for_pickup' => 'Siap Diambil',
        'completed' => 'Selesai',
        'picked_up' => 'Sudah Diambil',
        'unrepairable' => 'Tidak Bisa Diperbaiki',
        'cancelled' => 'Dibatalkan',
    ];

    $statusDots = [
        'received' => 'bg-blue-600 ring-blue-100',
        'diagnosing' => 'bg-purple-600 ring-purple-100',
        'waiting_approval' => 'bg-amber-500 ring-amber-100',
        'in_progress' => 'bg-indigo-600 ring-indigo-100',
        'waiting_parts' => 'bg-orange-500 ring-orange-100',
        'testing' => 'bg-violet-600 ring-violet-100',
        'ready_for_pickup' => 'bg-sky-500 ring-sky-100',
        'completed' => 'bg-emerald-500 ring-emerald-100',
        'picked_up' => 'bg-slate-600 ring-slate-200',
        'unrepairable' => 'bg-rose-600 ring-rose-100',
        'cancelled' => 'bg-rose-500 ring-rose-100',
    ];

    $items = collect($histories ?? [])->sortByDesc('created_at')->values();
    $totalCount = $items->count();
    $hasMore = $limit > 0 && $totalCount > $limit;
@endphp

<div {{ $attributes->merge(['class' => 'bg-white p-5 sm:p-6 rounded-lg border border-slate-200/80 shadow-2xs space-y-5']) }}
    @if ($hasMore) x-data="{ expanded: false }" @endif>
    <div class="pb-3.5 border-b border-slate-100 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
            @if ($totalCount > 0)
                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-xs font-medium tabular-nums">
                    {{ $totalCount }}
                </span>
            @endif
        </div>
    </div>

    @if ($totalCount > 0)
        <div>
            @foreach ($items as $history)
                @php
                    $fromStatus = $history->from_status;
                    $toStatus = $history->to_status;
                    $notes = (string) ($history->notes ?? '');
                    $isSameStatus = filled($fromStatus) && $fromStatus === $toStatus;
                    $isStatusChange = !$isSameStatus;

                    if ($isSameStatus) {
                        if (str_starts_with($notes, 'Pembayaran diterima')) {
                            $entryTitle = 'Pembayaran Diterima';
                            $dotClass = 'bg-emerald-500 ring-emerald-100';
                        } elseif (str_starts_with($notes, 'Koreksi pembayaran')) {
                            $entryTitle = 'Koreksi Pembayaran';
                            $dotClass = 'bg-amber-500 ring-amber-100';
                        } elseif (str_starts_with($notes, 'Pembayaran dibatalkan')) {
                            $entryTitle = 'Pembayaran Dibatalkan';
                            $dotClass = 'bg-rose-500 ring-rose-100';
                        } elseif (str_starts_with($notes, 'Penugasan teknisi')) {
                            $entryTitle = 'Penugasan Teknisi';
                            $dotClass = 'bg-sky-500 ring-sky-100';
                        } else {
                            $entryTitle = 'Catatan Aktivitas';
                            $dotClass = 'bg-slate-400 ring-slate-100';
                        }
                        $fromLabel = null;
                    } else {
                        $entryTitle = $statusLabels[$toStatus] ?? ucfirst(str_replace('_', ' ', (string) $toStatus));
                        $fromLabel = filled($fromStatus)
                            ? ($statusLabels[$fromStatus] ?? ucfirst(str_replace('_', ' ', (string) $fromStatus)))
                            : null;
                        $dotClass = $statusDots[$toStatus] ?? 'bg-primary-600 ring-primary-100';
                    }

                    $timeDisplay = $history->created_at->isAfter(now()->subDay())
                        ? $history->created_at->diffForHumans()
                        : $history->created_at->isoFormat('D MMM Y, HH:mm');

                    $isCollapsible = $hasMore && $loop->index >= $limit;
                    $isCollapsedLast = $hasMore && $loop->index === $limit - 1;
                @endphp

                <div class="relative pl-7 text-sm {{ $loop->last ? '' : ($isCollapsedLast ? '' : 'pb-6') }}"
                    @if ($isCollapsedLast) :class="expanded ? 'pb-6' : 'pb-0'" @endif
                    @if ($isCollapsible) x-show="expanded" x-cloak @endif>
                    @if (!$loop->last)
                        <span aria-hidden="true"
                            @if ($isCollapsedLast) x-show="expanded" x-cloak @endif
                            class="absolute left-3 top-2.5 -bottom-2.5 w-0.5 -translate-x-1/2 bg-slate-200"></span>
                    @endif

                    <span aria-hidden="true"
                        class="absolute left-3 top-2.5 z-10 -translate-x-1/2 -translate-y-1/2 w-3 h-3 rounded-full border-2 border-white {{ $loop->first ? 'ring-4' : 'ring-2' }} {{ $dotClass }}">
                    </span>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-3 min-h-5">
                        <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 leading-snug min-w-0">
                            @if ($isStatusChange && $fromLabel)
                                <span class="text-slate-400 font-normal">{{ $fromLabel }}</span>
                                <span class="text-slate-300 select-none" aria-hidden="true">&rarr;</span>
                            @endif
                            <span class="font-semibold text-slate-900">{{ $entryTitle }}</span>
                        </div>

                        <span class="text-xs text-slate-400 whitespace-nowrap shrink-0 tabular-nums"
                            title="{{ $history->created_at->isoFormat('D MMMM Y, HH:mm') }} WIB">
                            @if ($showActor && $history->user)
                                <span class="text-slate-500">{{ $history->user->name }}</span>
                                <span class="mx-1 text-slate-300">&bull;</span>
                            @endif
                            {{ $timeDisplay }}
                        </span>
                    </div>

                    @if (filled($history->notes))
                        <div
                            class="mt-2 p-3 sm:p-3.5 bg-slate-50 rounded-lg border border-slate-100 text-xs sm:text-sm text-slate-700 leading-relaxed font-normal">
                            {{ $history->notes }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($hasMore)
            <div class="pt-3 border-t border-slate-100 flex justify-center">
                <x-button type="button" variant="outline" @click="expanded = !expanded" class="w-full sm:w-auto">
                    <span class="inline-flex items-center gap-1.5">
                        <span x-show="!expanded">Lihat semua riwayat ({{ $totalCount }})</span>
                        <span x-show="expanded" x-cloak>Tampilkan lebih ringkas</span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': expanded }"
                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </x-button>
            </div>
        @endif
    @else
        <p class="text-sm text-slate-500 text-center py-6">{{ $emptyText }}</p>
    @endif
</div>
