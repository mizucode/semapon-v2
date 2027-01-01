@php
    $previews = [
        ['laptop', 'Catat sekali', 'Data perangkat dan keluhan langsung tersedia untuk teknisi.', 'Antrean order di laptop'],
        ['tablet', 'Pantau pengerjaan', 'Lihat siapa yang menangani setiap order dan mana yang siap diambil.', 'Dashboard teknisi di tablet'],
        ['smartphone', 'Bagikan progres', 'Pelanggan bisa mengecek status servis sendiri dengan kode pelacakan.', 'Pelacakan servis di HP'],
    ];
@endphp

<section class="overflow-hidden bg-slate-50"
    x-data="{
        slide: 0,
        playing: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        timer: null,
        start() {
            this.stop()
            this.timer = setInterval(() => {
                if (this.playing && !document.hidden) {
                    this.slide = (this.slide + 1) % {{ count($previews) }}
                }
            }, 5000)
        },
        stop() { clearInterval(this.timer) },
        destroy() { this.stop() },
        select(index) { this.slide = index; this.playing = false }
    }">
    <div class="landing-wrap grid grid-cols-1 items-center gap-10 py-14 lg:grid-cols-[40%_60%] lg:gap-0 lg:py-20">
        <div>
            <h2 class="text-3xl leading-[1.08] font-bold tracking-tight text-[#0c2047] sm:text-[clamp(2.5rem,4.2vw,3.6rem)]">Mudah digunakan,<br>fitur lengkap</h2>
            <p class="mt-5 max-w-lg leading-relaxed text-slate-600 lg:pr-6">Dari meja penerimaan hingga kasir, tim Anda bisa mengikuti setiap tahap servis lewat laptop, tablet, atau HP.</p>
            <ul class="mt-7 space-y-2 lg:mr-6">
                @foreach ($previews as [$icon, $title, $detail])
                    <li>
                        <button type="button" @click="select({{ $loop->index }})" :aria-pressed="slide === {{ $loop->index }}"
                            class="group flex w-full cursor-pointer gap-4 rounded-2xl border border-transparent p-3 text-left hover:bg-blue-50 aria-pressed:border-primary-200 aria-pressed:bg-white aria-pressed:shadow-sm motion-safe:transition sm:p-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-100 text-primary-600 group-aria-pressed:bg-primary-600 group-aria-pressed:text-white motion-safe:transition-colors">
                                <i data-lucide="{{ $icon }}" class="size-5" aria-hidden="true"></i>
                            </span>
                            <span>
                                <span class="block font-bold group-aria-pressed:text-primary-600">{{ $title }}</span>
                                <span class="mt-1 block text-sm leading-relaxed text-slate-600">{{ $detail }}</span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="mx-auto w-full max-w-3xl" x-intersect:enter="start()" x-intersect:leave="stop()">
            <svg viewBox="0 0 1400 1020" class="pointer-events-none w-full" aria-hidden="true">
                <defs>
                    <linearGradient id="metal">
                        <stop stop-color="#888"/><stop offset=".03" stop-color="#eee"/><stop offset=".5" stop-color="#aaa"/><stop offset=".97" stop-color="#eee"/><stop offset="1" stop-color="#777"/>
                    </linearGradient>
                </defs>
                <rect x="330" y="140" width="740" height="740" rx="104" fill="#dce8fc" transform="rotate(45 700 510)"/>
                <g :class="{ 'opacity-0': slide !== 0 }" class="motion-safe:transition-opacity motion-safe:duration-500" style="filter:drop-shadow(0 16px 17px #13223b38)">
                    <rect x="85" y="88" width="1210" height="780" rx="34" fill="#101012" stroke="#666" stroke-width="3"/>
                    <rect x="104" y="107" width="1172" height="732" rx="14" fill="white"/>
                    <rect x="633" y="96" width="114" height="29" rx="9" fill="#101012"/>
                    <image href="{{ asset('assets/logo/semapon-logo-primary.svg') }}" x="136" y="133" width="148" height="33"/>
                    <foreignObject aria-hidden="true" x="104" y="188" width="1172" height="651">
                        <div xmlns="http://www.w3.org/1999/xhtml" inert class="h-full overflow-hidden bg-slate-100 pt-5 [&>div]:mt-0!">
                            <x-order.preview />
                        </div>
                    </foreignObject>
                    <path d="M8 862H1372Q1372 895 1315 895H65Q8 895 8 862" fill="url(#metal)"/>
                </g>
                <g transform="translate(154 118) scale(1.3)" :class="{ 'opacity-0': slide !== 1 }" class="motion-safe:transition-opacity motion-safe:duration-500" x-cloak style="filter:drop-shadow(0 11px 12px #10192855)">
                    <rect width="840" height="603" rx="36" fill="#141416" stroke="#777" stroke-width="3"/>
                    <rect x="22" y="22" width="796" height="559" rx="14" fill="#f5f8fc"/>
                    <image href="{{ asset('assets/logo/semapon-logo-primary.svg') }}" x="46" y="42" width="125" height="28"/>
                    <foreignObject x="46" y="106" width="748" height="462">
                        <div xmlns="http://www.w3.org/1999/xhtml" inert class="space-y-5 text-slate-900">
                            <h3 class="text-2xl font-bold">Dashboard Teknisi</h3>
                            <div class="grid grid-cols-3 gap-4">
                                <x-stat-card label="Tugas Aktif" value="7" icon="wrench" rounded="rounded-lg" />
                                <x-stat-card label="Siap Diambil" value="5" icon="package-check" rounded="rounded-lg" />
                                <x-stat-card label="Selesai Hari Ini" value="8" icon="check-circle-2" rounded="rounded-lg" />
                            </div>
                            <x-card title="Antrean Servis" rounded="rounded-lg">
                                <div class="divide-y divide-slate-100">
                                    @foreach ([['Raka Putra', 'iPhone 13', 'received'], ['Maya Sari', 'Galaxy S23', 'in_progress'], ['Fajar Adi', 'Redmi Note 12', 'ready_for_pickup']] as [$customer, $device, $status])
                                        <div class="grid grid-cols-3 items-center py-3 font-medium">
                                            <span>{{ $customer }}</span>
                                            <span class="text-slate-500">{{ $device }}</span>
                                            <x-status-dot :status="$status" />
                                        </div>
                                    @endforeach
                                </div>
                            </x-card>
                        </div>
                    </foreignObject>
                </g>
                <g transform="translate(478 60) scale(2)" :class="{ 'opacity-0': slide !== 2 }" class="motion-safe:transition-opacity motion-safe:duration-500" x-cloak style="filter:drop-shadow(0 10px 10px #10192855)">
                    <rect width="222" height="450" rx="39" fill="#111" stroke="#777" stroke-width="4"/>
                    <rect x="9" y="9" width="204" height="432" rx="31" fill="white"/>
                    @php
                        $histories = collect(['received', 'diagnosing', 'in_progress', 'testing', 'ready_for_pickup'])
                            ->map(fn (string $status, int $index): object => (object) [
                                'from_status' => null,
                                'notes' => null,
                                'to_status' => $status,
                                'created_at' => now()->subMinutes(135 - 30 * $index),
                            ]);
                    @endphp
                    <foreignObject x="9" y="9" width="340" height="720" transform="translate(3.6 3.6) scale(.6)">
                        <div xmlns="http://www.w3.org/1999/xhtml" inert class="h-full space-y-5 overflow-hidden rounded-[50px] bg-slate-50 px-4 pt-16">
                            <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="" class="mx-auto h-7">
                            <x-card rounded="rounded-lg">
                                <p class="mb-2 text-lg font-bold">Xiaomi Redmi Note 12</p>
                                <x-status-dot status="ready_for_pickup" />
                            </x-card>
                            <x-order.history-timeline :histories="$histories" :show-actor="false" title="Riwayat Servis" />
                        </div>
                    </foreignObject>
                    <rect x="78" y="17" width="66" height="17" rx="9"/>
                </g>
            </svg>
            <div class="flex items-center justify-center gap-2 text-sm font-medium text-slate-600">
                @foreach ($previews as $preview)
                    <span x-show="slide === {{ $loop->index }}" x-cloak>{{ $preview[3] }}</span>
                @endforeach
                <div class="flex">
                    @foreach ($previews as $preview)
                        <button type="button" class="group grid size-7 cursor-pointer place-items-center" aria-label="{{ $preview[3] }}"
                            :aria-pressed="slide === {{ $loop->index }}" @click="select({{ $loop->index }})">
                            <span class="h-2 w-2 rounded-full bg-slate-300 group-hover:bg-primary-400 group-aria-pressed:w-5 group-aria-pressed:bg-primary-600 motion-safe:transition-all"></span>
                        </button>
                    @endforeach
                </div>
                <button type="button" class="grid size-9 cursor-pointer place-items-center rounded-full border border-slate-200 bg-white text-primary-600 hover:bg-blue-50"
                    @click="playing = !playing; start()" :aria-label="playing ? 'Jeda pratinjau' : 'Putar pratinjau'">
                    <span x-show="playing"><i data-lucide="pause" class="size-4"></i></span>
                    <span x-show="!playing" x-cloak><i data-lucide="play" class="size-4"></i></span>
                </button>
            </div>
        </div>
    </div>
</section>
