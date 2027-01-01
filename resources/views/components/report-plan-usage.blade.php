@props(['limits', 'exportsUsed'])

<div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
    @if ($limits['report_days'] !== null)
        <x-plan-lock feature="report_days" :limit="$limits['report_days']">Rentang laporan maks. {{ $limits['report_days'] }} hari</x-plan-lock>
    @else
        Rentang laporan tanpa batas
    @endif
    <span>· Excel bulan ini {{ $exportsUsed }} / {{ $limits['excel'] ?? '∞' }}</span>
</div>
