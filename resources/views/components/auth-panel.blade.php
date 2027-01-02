@push('styles')
    <style>
        .auth-shell {
            --surface: #f4f7fb; --intro: #f9fbfe; --ink: #10234a; --muted: #506381; --line: #dbe3f0;
            --field: white; --edge: #b8c6dc; --accent: #205cdb; --tint: #eaf2ff; --error: #be123c;
            color: var(--ink); background: var(--surface);
        }
        .auth-shell .auth-brand { background: radial-gradient(ellipse at 90% 105%, #488ffa1c, transparent 60%), var(--intro); }
        .auth-shell .auth-brand { container: auth-brand / size; }
        @container auth-brand (height < 660px) {
            .auth-brand .brand-intro { padding-block: 1rem; }
            .auth-brand h2 { font-size: 2.35rem; }
            .auth-brand ul { margin-top: 1.25rem; font-size: 1rem; }
        }
        @container auth-brand (height < 460px) {
            .auth-brand ul { display: none; }
        }
        @container auth-brand (height < 270px) {
            .auth-brand .brand-intro { display: none; }
            .auth-brand footer { margin-top: auto; }
        }
        .auth-shell .auth-field {
            width: 100%; display: block; border-radius: .5rem; color: var(--ink);
            border: 1px solid var(--edge); background: var(--field); padding-inline: .95rem; font-size: 1rem;
        }
        .auth-shell input.auth-field { height: 3rem; }
        .auth-shell textarea.auth-field { min-height: 6rem; padding-block: .75rem; line-height: 1.5; resize: vertical; }
        .auth-shell .auth-field:focus { border-color: var(--accent); outline: 3px solid #377dff24; }
        .auth-shell .auth-field[aria-invalid="true"] { border-color: var(--error); }
        .auth-shell .auth-field::placeholder { color: var(--muted); opacity: .74; }
        .auth-shell .auth-label { display: block; margin-bottom: .5rem; font-size: .9rem; font-weight: 600; }
        .auth-shell .auth-error { margin-top: .35rem; font-size: .8rem; color: var(--error); }
        .auth-shell .auth-action { height: 3.25rem; width: 100%; border-radius: .5rem; font-size: 1rem; }
        .auth-shell .auth-alt { background: var(--field); color: var(--ink); border-color: var(--edge); }
        .auth-shell .auth-alt:hover { background: var(--tint); border-color: var(--accent); }
    </style>
@endpush

@php
    $copyright = '© '.date('Y').' Semapon by Kiranatech Solutions. All Rights Reserved.';
@endphp

<div class="auth-shell grid min-h-dvh lg:h-dvh lg:grid-cols-2 lg:grid-rows-1"
    x-data="{ en: false }" lang="id">
    <aside class="auth-brand relative isolate hidden flex-col overflow-clip border-r border-[var(--line)] px-[8.5%] pt-[6vh] pb-8 lg:flex">
        <img src="{{ asset('assets/logo/semapon-icon-primary.svg') }}" alt="" class="pointer-events-none absolute -right-[18%] -bottom-[14%] -z-10 w-[77%] -rotate-12 opacity-[0.045]">
        <a href="{{ route('home') }}" class="w-fit">
            <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-9 xl:h-10">
        </a>
        <div class="brand-intro my-auto py-14">
            <h2 class="text-[clamp(2.75rem,3.8vw,4.25rem)] leading-[1.08] font-bold tracking-[-0.045em]">
                <span x-show="!en">Kelola toko<br>servis HP<br><span class="text-[var(--accent)]">tanpa ribet.</span></span>
                <span x-show="en" x-cloak>Manage your<br>repair shop<br><span class="text-[var(--accent)]">without the hassle.</span></span>
            </h2>
            <ul class="mt-10 space-y-5 text-lg leading-relaxed text-[var(--muted)] xl:text-xl">
                @foreach ([
                    ['Catat order, bagi tugas teknisi, dan pantau stok suku cadang.', 'Record orders, assign technicians, and track spare parts stock.'],
                    ['Lihat siapa yang menangani setiap order dan mana yang siap diambil.', 'See who handles each order and which devices are ready for pickup.'],
                    ['Pelanggan bisa cek status servis tanpa perlu menghubungi toko.', 'Customers can check repair status without contacting the shop.'],
                ] as [$id, $en])
                    <li class="flex gap-3.5"><i data-lucide="check" class="mt-1 size-6 shrink-0 text-[var(--accent)]"></i><span x-text="en ? @js($en) : @js($id)">{{ $id }}</span></li>
                @endforeach
            </ul>
        </div>
        <footer class="flex flex-wrap items-center gap-4 text-sm text-[var(--muted)]">
            <span class="w-full">{{ $copyright }}</span>
            @unless (request()->routeIs('stores.create'))
                <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
                <a href="{{ route('help') }}" class="hover:underline">Bantuan</a>
            @endunless
            <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="hover:underline">Ketentuan Layanan</a>
            <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="hover:underline">Kebijakan Privasi</a>
        </footer>
    </aside>
    <main class="flex min-w-0 flex-col px-5 py-6 sm:px-10 lg:overflow-y-auto lg:px-[8%]">
        <a href="{{ route('home') }}" class="w-fit lg:hidden">
            <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-6 sm:h-8">
        </a>
        <div class="mx-auto my-auto w-full max-w-[500px] py-9 lg:py-6">
            {{ $slot }}
        </div>
        @unless (request()->routeIs('stores.create'))
            <a href="{{ route('help') }}" class="self-center text-sm font-medium text-[var(--accent)] hover:underline lg:hidden">Bantuan</a>
        @endunless
        <p class="mt-5 text-center text-xs leading-relaxed text-[var(--muted)] lg:hidden">{{ $copyright }}</p>
    </main>
</div>
