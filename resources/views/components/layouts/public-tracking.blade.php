@props([
    'title' => 'Status Servis HP',
    'storeName' => 'SEMAPON Servis',
    'storePhone' => null,
    'storeLogo' => null,
])

@push('meta')
    <meta name="robots" content="noindex, nofollow">
@endpush

<x-layouts.base :title="$title.' — '.$storeName">
    @push('styles')
        <style>
            .landing-hero {
                background: radial-gradient(ellipse at 12% 80%, #d8edff 0%, transparent 47%),
                    radial-gradient(ellipse at 88% 85%, #dce7ff 0%, transparent 48%),
                    linear-gradient(#fff 6%, #edf2ff 90%);
            }
            .landing-hero::before {
                content: "";
                position: absolute;
                inset: 0;
                z-index: -1;
                background: radial-gradient(circle, #497fcc42 1px, transparent 1.4px) center / 22px 22px;
                mask-image: radial-gradient(ellipse at 50% 18%, transparent 26%, #000 74%);
            }
        </style>
    @endpush

    <div class="flex min-h-dvh flex-col bg-[#f1f6ff] text-[#10234a]">
        <main class="flex flex-1 flex-col">
            {{ $slot }}
        </main>
        <footer class="border-t border-blue-100 bg-white/80 px-4 py-5 text-center text-xs text-slate-500">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-x-2 gap-y-1">
                <span>Didukung oleh</span>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex items-center hover:opacity-80">
                    <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-4">
                </a>
                <span aria-hidden="true" class="text-slate-300">·</span>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="hover:text-primary-600 hover:underline">
                    Kelola toko servis Anda secara gratis
                </a>
            </div>
        </footer>
    </div>
</x-layouts.base>
