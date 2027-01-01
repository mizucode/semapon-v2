<x-layouts.landing title="Lacak Status Servis — SEMAPON">
    <section class="landing-hero relative isolate flex flex-1 items-center overflow-hidden px-4 py-14 sm:py-20 lg:py-24">
        <div class="mx-auto w-full max-w-3xl text-center">
            <h1 class="text-[clamp(2.5rem,5vw,4.5rem)] leading-[1.08] font-bold tracking-[-0.055em] text-[#0c2047]">
                Lacak <span class="relative inline-block text-primary-600">status servis
                    <svg aria-hidden="true" class="absolute -bottom-[0.14em] left-0 h-[0.19em] w-full" viewBox="0 0 420 18" preserveAspectRatio="none" fill="none">
                        <path d="M3 15Q172 -10 416 10Q214 4 3 17Z" fill="#85baff"/>
                    </svg>
                </span>
            </h1>
            <p id="tracking-hint" class="mx-auto mt-7 max-w-lg leading-relaxed text-balance text-slate-600 sm:text-lg">
                Masukkan nomor order dari nota atau pesan WhatsApp toko untuk melihat perkembangan servis Anda.
            </p>

            <form class="mx-auto mt-8 max-w-2xl rounded-2xl border border-blue-100 bg-white p-5 text-left shadow-xl shadow-blue-900/10 sm:mt-10 sm:rounded-3xl sm:p-8"
                x-data="{ token: '' }" @submit.prevent="if (token.trim()) window.location.href = @js(route('tracking.show', ['token' => 'TOKEN_VALUE'])).replace('TOKEN_VALUE', encodeURIComponent(token.trim()))">
                <label for="tracking-code" class="mb-2 block text-sm font-semibold sm:text-base">Nomor order</label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input id="tracking-code" maxlength="64" required pattern=".*\S.*" x-model="token" type="text" autocomplete="off" spellcheck="false"
                        aria-describedby="tracking-hint" placeholder="Contoh ORD-261227-8K4M2P9X"
                        class="h-12 min-w-0 rounded-lg border border-slate-300 px-3 text-base placeholder:text-sm placeholder:text-slate-400 focus:border-primary-600 focus:ring-3 focus:ring-primary-100 focus:outline-none sm:h-14 sm:flex-1 sm:px-4 sm:placeholder:text-base">
                    <x-button type="submit" icon="scan-search" size="lg" class="h-12! sm:h-14!">Lacak Servis</x-button>
                </div>
            </form>

            <details class="group mx-auto mt-6 max-w-md text-sm">
                <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-lg font-semibold text-primary-600 hover:text-primary-700 [&::-webkit-details-marker]:hidden">
                    <i data-lucide="circle-question-mark" class="size-4 shrink-0" aria-hidden="true"></i>
                    Tidak menemukan nomor order?
                    <i data-lucide="chevron-down" class="size-4 shrink-0 group-open:rotate-180 motion-safe:transition-transform" aria-hidden="true"></i>
                </summary>
                <p class="mt-3 leading-relaxed text-balance text-slate-600">Cari kode berawalan <strong>ORD-</strong> pada nota servis. Jika nota hilang, hubungi toko tempat Anda menyerahkan perangkat untuk meminta kembali nomor order.</p>
            </details>
        </div>
    </section>
</x-layouts.landing>
