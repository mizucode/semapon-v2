@props(['homeUrl' => ''])

@php
    $navigation = [
        'fitur' => 'Fitur',
        'solusi' => 'Solusi',
        'cara-kerja' => 'Cara Kerja',
        'harga' => 'Paket & Harga',
        'faq' => 'FAQ',
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-slate-100 bg-white" x-data="{ menu: false }" @keydown.escape.window="menu = false" @click.outside="menu = false">
    <div class="landing-wrap flex h-[68px] items-center gap-3 whitespace-nowrap sm:gap-5 lg:h-[84px] xl:gap-14">
        <a href="{{ route('home') }}" class="shrink-0">
            <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-6 min-[370px]:h-7 sm:h-7 xl:h-9">
        </a>
        <nav aria-label="Navigasi utama" class="hidden items-center gap-4 text-sm font-medium lg:flex xl:gap-10 xl:text-[15px]">
            @foreach ($navigation as $id => $label)
                <a href="{{ $homeUrl }}#{{ $id }}" class="transition-colors hover:text-primary-600">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ml-auto flex items-center gap-3 sm:gap-4">
            <a href="{{ route('login') }}" class="hidden text-sm font-semibold hover:text-primary-600 lg:block">Masuk</a>
            <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-primary-700 sm:px-5">
                Mulai Gratis <i data-lucide="chevron-right" class="hidden size-4 sm:block"></i>
            </a>
            <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-label="Menu navigasi" class="cursor-pointer rounded-lg lg:hidden">
                <i data-lucide="menu" class="size-6" x-show="!menu"></i>
                <i data-lucide="x" class="size-6" x-show="menu" x-cloak></i>
            </button>
        </div>
    </div>
    <nav x-cloak x-show="menu" x-transition @click="menu = false" class="absolute inset-x-0 top-full bg-white px-[5%] pb-4 shadow-xl lg:hidden" aria-label="Navigasi seluler">
        @foreach ($navigation as $id => $label)
            <a class="block border-t border-slate-100 py-3 text-sm font-medium" href="{{ $homeUrl }}#{{ $id }}">{{ $label }}</a>
        @endforeach
        <a href="{{ route('login') }}" class="block py-3 font-semibold text-primary-600">Masuk</a>
    </nav>
</header>
