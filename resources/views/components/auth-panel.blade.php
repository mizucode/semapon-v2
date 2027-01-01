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
            .auth-brand h2 { font-size: 2rem; }
            .auth-brand ul { margin-top: 1rem; font-size: .875rem; }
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
            <h2 class="text-[clamp(2.35rem,3.1vw,3.55rem)] leading-[1.1] font-bold tracking-[-0.045em]">
                <span x-show="!en">Semua urusan<br>servis HP di<br><span class="text-[var(--accent)]">satu tempat.</span></span>
                <span x-show="en" x-cloak>Manage your<br>repair shop in<br><span class="text-[var(--accent)]">one place.</span></span>
            </h2>
            <ul class="mt-9 space-y-5 text-base text-[var(--muted)] xl:text-lg">
                @foreach ([
                    ['Catat order dan pantau progres perbaikan.', 'Track repair orders and progress.'],
                    ['Kelola teknisi, stok suku cadang, dan kas toko.', 'Manage technicians, parts, and cash flow.'],
                    ['Kirim kabar servis ke pelanggan lewat WhatsApp.', 'Send repair updates to customers via WhatsApp.'],
                ] as [$id, $en])
                    <li class="flex gap-3"><i data-lucide="check" class="mt-0.5 size-5 shrink-0 text-[var(--accent)]"></i><span x-text="en ? @js($en) : @js($id)">{{ $id }}</span></li>
                @endforeach
            </ul>
        </div>
        <footer class="flex flex-wrap items-center gap-4 text-sm text-[var(--muted)]">
            <span class="w-full">{{ $copyright }}</span>
            @if (request()->routeIs('stores.create'))
                <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="hover:underline">Ketentuan Layanan</a>
                <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="hover:underline">Kebijakan Privasi</a>
            @else
                <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
                <a href="{{ route('home') }}#faq" class="hover:underline">Bantuan</a>
            @endif
        </footer>
    </aside>
    <main class="flex min-w-0 flex-col px-5 py-6 sm:px-10 lg:overflow-y-auto lg:px-[8%]">
        <a href="{{ route('home') }}" class="w-fit lg:hidden">
            <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-6 sm:h-8">
        </a>
        <div class="mx-auto my-auto w-full max-w-[500px] py-9 lg:py-6">
            {{ $slot }}
        </div>
        <p class="mt-5 text-center text-xs leading-relaxed text-[var(--muted)] lg:hidden">{{ $copyright }}</p>
    </main>
</div>
