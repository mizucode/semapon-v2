@props(['stats', 'compact' => false])

<div class="grid {{ $compact ? 'grid-cols-2 md:grid-cols-4 gap-2 sm:gap-4' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5' }}">
    <x-stat-card label="Antrean & Proses" :value="$stats['total_active']" />
    <x-stat-card label="Siap Diambil" :value="$stats['waiting_pickup']" />
    <x-stat-card label="Selesai Hari Ini" :value="$stats['completed_today']" />
    <x-stat-card label="Servis Bulan Ini" :value="$stats['total_month']" />
</div>
