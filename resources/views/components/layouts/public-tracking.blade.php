@props([
    'title' => 'Status Servis HP',
    'storeName' => 'SEMAPON Servis',
    'storePhone' => null,
    'storeLogo' => null,
])

<x-layouts.base :title="$title . ' — ' . $storeName">
    @push('meta')
        <meta name="robots" content="noindex, nofollow">
    @endpush
    <div class="min-h-screen bg-slate-50 flex flex-col justify-between">
        <!-- Public Tracking Top Bar -->
        <header class="bg-white border-b border-slate-200/80 sticky top-0 z-30 shadow-2xs">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    @if ($storeLogo)
                        <img
                            src="{{ asset('storage/'.$storeLogo) }}"
                            alt="Logo {{ $storeName }}"
                            class="w-8 h-8 object-contain shrink-0"
                        />
                    @else
                        <div class="w-8 h-8 rounded-lg bg-primary-600 text-white flex items-center justify-center font-bold text-xs shadow-2xs shrink-0">
                            <i data-lucide="smartphone" class="w-4 h-4"></i>
                        </div>
                    @endif
                    <div>
                        <h1 class="text-sm font-bold text-slate-900 tracking-tight leading-none">{{ $storeName }}</h1>
                        <span class="text-2xs text-slate-400">Tracking Servis Real-Time</span>
                    </div>
                </div>

                <span class="text-xs font-medium text-slate-500">
                    Tracking Servis
                </span>
            </div>
        </header>

        <!-- Main Tracking Content -->
        <main class="flex-1 max-w-6xl w-full mx-auto p-4 sm:p-6">
            {{ $slot }}
        </main>

        <!-- Public Footer -->
        <footer class="py-6 text-center text-xs text-slate-400 border-t border-slate-200/60 bg-white">
            <p>Didukung oleh <span class="font-semibold text-slate-600">SEMAPON</span> — Sistem Servis HP</p>
        </footer>
    </div>
</x-layouts.base>
