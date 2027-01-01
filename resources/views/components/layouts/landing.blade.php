@props(['title'])

<x-layouts.base :title="$title">
    @push('styles')
        <style>
            .landing-wrap { width: min(90%, 1216px); margin-inline: auto; }
            @media (prefers-reduced-motion: no-preference) {
                html { scroll-behavior: smooth; }
                @keyframes landing-enter {
                    from { opacity: 0; translate: 0 18px; }
                    to { opacity: 1; translate: 0 0; }
                }
                .landing-hero > div { animation: landing-enter .4s ease-out; }
                footer a { transition: color .2s; }
            }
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

    @php($homeUrl = request()->routeIs('home') ? '' : route('home'))

    <div class="flex min-h-dvh flex-col bg-white text-[#10234a]">
        <x-landing-header :home-url="$homeUrl" />
        <main class="flex flex-1 flex-col">
            {{ $slot }}
        </main>
        <x-landing-footer :home-url="$homeUrl" />
    </div>
</x-layouts.base>
