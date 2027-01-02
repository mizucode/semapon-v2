@php
    $email = \App\Models\PlatformSetting::getValue('support_email', 'support@semapon.com');
@endphp

<x-layouts.landing title="Pusat Bantuan ? SEMAPON">
    <section class="landing-hero relative isolate flex-1 overflow-hidden px-5 py-12 sm:py-20">
        <div class="mx-auto max-w-5xl">
            <h1 class="text-center text-4xl font-bold tracking-tight text-[#0c2047] sm:text-5xl">Pusat <span class="text-primary-600">Bantuan</span></h1>
            <p class="mt-4 text-center leading-relaxed text-balance text-slate-600 sm:text-lg">Temukan panduan singkat atau hubungi tim Semapon.</p>

            <div class="mt-10 grid items-start gap-6 lg:grid-cols-[1.2fr_1fr]">
                <div class="rounded-2xl border border-blue-100 bg-white px-6 shadow-sm sm:px-8">
                    @foreach ([
                        ['key-round', 'Lupa kata sandi?', 'Masukkan email akun Anda untuk menerima tautan pemulihan.', 'password.request', 'Atur ulang kata sandi'],
                        ['log-in', 'Sulit masuk dengan Google?', 'Jika sudah punya akun Semapon, masuk dengan kata sandi lalu hubungkan Google di Pengaturan Profil & Keamanan. Pilih akun Google dengan email yang sama.', 'login', 'Ke halaman masuk'],
                        ['scan-search', 'Ingin mengecek status servis?', 'Gunakan nomor order dari nota atau pesan WhatsApp toko. Untuk pertanyaan tentang biaya dan garansi, hubungi toko tempat Anda menyerahkan perangkat.', 'tracking.lookup', 'Lacak status servis'],
                    ] as [$icon, $heading, $description, $route, $label])
                        <section class="flex gap-4 border-b border-slate-100 py-6 last:border-0">
                            <i data-lucide="{{ $icon }}" class="mt-0.5 size-5 shrink-0 text-primary-600" aria-hidden="true"></i>
                            <div>
                                <h2 class="font-bold">{{ $heading }}</h2>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                                <a href="{{ route($route) }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-primary-600 hover:underline">
                                    {{ $label }} <i data-lucide="arrow-right" class="size-4" aria-hidden="true"></i>
                                </a>
                            </div>
                        </section>
                    @endforeach
                </div>

                <section class="min-w-0 rounded-2xl border border-blue-100 bg-white p-6 shadow-xl shadow-blue-900/10 sm:p-8">
                    <div class="flex size-12 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                        <i data-lucide="mail" class="size-6" aria-hidden="true"></i>
                    </div>
                    <h2 class="mt-5 text-xl font-bold">Hubungi tim Semapon</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Ceritakan kendala Anda melalui email. Sertakan nama toko, waktu kejadian, dan pesan kesalahan jika ada.</p>
                    <a href="mailto:{{ $email }}" class="mt-5 block rounded-xl bg-primary-600 px-4 py-3 text-center font-semibold break-all text-white hover:bg-primary-700">{{ $email }}</a>
                    <p class="mt-4 text-xs leading-relaxed text-slate-500">Jangan sertakan kata sandi, kode OTP, atau data pribadi pelanggan.</p>
                </section>
            </div>
        </div>
    </section>
</x-layouts.landing>
