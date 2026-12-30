@props([
    'status' => null,
    'variant' => null,
])

@php
    $dotColors = [
        // Service order statuses
        'received' => 'bg-blue-600',
        'diagnosing' => 'bg-purple-600',
        'waiting_approval' => 'bg-amber-500',
        'in_progress' => 'bg-indigo-600',
        'waiting_parts' => 'bg-orange-500',
        'testing' => 'bg-violet-600',
        'ready_for_pickup' => 'bg-sky-500',
        'completed' => 'bg-emerald-500',
        'picked_up' => 'bg-slate-700',
        'unrepairable' => 'bg-rose-600',
        'cancelled' => 'bg-rose-500',
        'pending' => 'bg-amber-500',

        // Payment statuses
        'unpaid' => 'bg-rose-500',
        'partially_paid' => 'bg-amber-500',
        'paid' => 'bg-emerald-500',

        // Generic / Store / User statuses
        'active' => 'bg-emerald-500',
        'inactive' => 'bg-slate-400',
        'suspended' => 'bg-rose-600',
        'closed' => 'bg-slate-500',
        'expired' => 'bg-amber-600',
        'trial' => 'bg-blue-500',

        // Variants
        'primary' => 'bg-blue-600',
        'success' => 'bg-emerald-500',
        'danger' => 'bg-rose-500',
        'warning' => 'bg-amber-500',
        'info' => 'bg-sky-500',
        'slate' => 'bg-slate-400',
        'purple' => 'bg-purple-600',
        'indigo' => 'bg-indigo-600',
    ];

    $labels = [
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
        'pending' => 'Menunggu',
        'unpaid' => 'Belum Lunas',
        'partially_paid' => 'Sebagian (DP)',
        'paid' => 'Lunas',
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'suspended' => 'Ditangguhkan',
        'closed' => 'Tutup',
        'expired' => 'Kedaluwarsa',
        'trial' => 'Masa Percobaan',
    ];

    $key = $variant ?? $status;
    $dotClass = $dotColors[$key] ?? 'bg-slate-400';
    $displayText = $slot->isNotEmpty()
        ? $slot
        : ($labels[$status] ?? ucfirst(str_replace('_', ' ', (string) $status)));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 whitespace-nowrap shrink-0']) }}>
    <span class="w-2 h-2 rounded-full shrink-0 {{ $dotClass }}"></span>
    <span>{{ $displayText }}</span>
</span>
