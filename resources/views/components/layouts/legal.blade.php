@props(['title', 'sections'])

@php
    $email = \App\Models\PlatformSetting::getValue('support_email', 'support@semapon.com');
@endphp

<x-layouts.base :title="$title.' — SEMAPON'">
    <div class="min-h-dvh bg-white text-[#10234a]">
        <header class="border-b border-slate-100">
            <div class="mx-auto flex min-h-20 w-[90%] max-w-6xl flex-wrap items-center justify-between gap-4 py-4">
                <a href="{{ route('home') }}">
                    <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-6 sm:h-8">
                </a>
                <nav aria-label="Dokumen layanan" class="flex gap-5 text-sm font-medium text-slate-600">
                    @foreach (['terms' => 'Ketentuan Layanan', 'privacy' => 'Kebijakan Privasi'] as $route => $label)
                        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                            class="hover:text-primary-600 aria-[current=page]:font-semibold aria-[current=page]:text-primary-600">{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
        </header>
        <main>
            <div class="bg-[#f1f6ff] py-10 sm:py-16">
                <div class="mx-auto w-[90%] max-w-6xl">
                    <p class="mb-4 text-sm font-semibold text-primary-600">Semapon by Kiranatech Solutions</p>
                    <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-5xl">{{ $title }}</h1>
                    <div class="mt-5 max-w-3xl leading-relaxed text-slate-600">{{ $slot }}</div>
                </div>
            </div>
            <div class="mx-auto grid w-[90%] max-w-6xl items-start gap-10 py-10 lg:grid-cols-[17rem_1fr] lg:gap-16 lg:py-16">
                <nav aria-label="Daftar isi" class="rounded-2xl bg-slate-50 p-5 lg:sticky lg:top-6">
                    <h2 class="font-bold">Daftar isi</h2>
                    <ol class="mt-4 space-y-3 text-sm text-slate-600">
                        @foreach ($sections as $heading => $paragraphs)
                            <li><a href="#bagian-{{ $loop->iteration }}" class="hover:text-primary-600">{{ $loop->iteration }}. {{ $heading }}</a></li>
                        @endforeach
                        <li><a href="#kontak" class="font-medium text-primary-600">Hubungi kami</a></li>
                    </ol>
                </nav>
                <article class="min-w-0 space-y-10">
                    @foreach ($sections as $heading => $paragraphs)
                        <section id="bagian-{{ $loop->iteration }}" class="scroll-mt-8">
                            <h2 class="text-xl font-bold tracking-tight sm:text-2xl">{{ $loop->iteration }}. {{ $heading }}</h2>
                            @foreach ($paragraphs as $paragraph)
                                <p class="mt-3 leading-7 text-slate-600">{{ $paragraph }}</p>
                            @endforeach
                        </section>
                    @endforeach
                    <section id="kontak" class="rounded-2xl bg-primary-50 p-6">
                        <h2 class="text-xl font-bold">Hubungi kami</h2>
                        <p class="mt-3 leading-7 text-slate-600">
                            Kirim pertanyaan atau permintaan Anda ke Kiranatech Solutions melalui
                            <a href="mailto:{{ $email }}" class="font-semibold break-all text-primary-600 hover:underline">{{ $email }}</a>.
                            Sertakan informasi yang diperlukan untuk mengenali akun atau toko Anda. Jangan kirim kata sandi atau kode akses perangkat.
                        </p>
                    </section>
                </article>
            </div>
        </main>
        <footer class="border-t border-slate-200 py-8 text-center text-xs text-slate-500">
            © {{ date('Y') }} Semapon by Kiranatech Solutions. All Rights Reserved.
        </footer>
    </div>
</x-layouts.base>
