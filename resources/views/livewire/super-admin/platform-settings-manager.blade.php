<div class="space-y-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pengaturan Platform</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Konfigurasi identitas platform, kebijakan trial & masa tenggang, metode pembayaran, dan mode pemeliharaan.</p>
    </div>

    <form wire:submit="saveSettings" class="space-y-4">
        <x-card rounded="rounded-2xl">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Identitas & Kebijakan Langganan</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Platform</label>
                    <input type="text" wire:model="platform_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('platform_name') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="support-email" class="block font-semibold text-slate-700 mb-1">Email Dukungan</label>
                    <input id="support-email" type="email" wire:model="support_email" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    <p class="mt-1 text-slate-500">Alamat ini tampil di <a href="{{ route('help') }}" target="_blank" rel="noopener" class="text-primary-600 underline">Pusat Bantuan</a>, Ketentuan Layanan, dan Kebijakan Privasi.</p>
                    @error('support_email') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="support-whatsapp" class="block font-semibold text-slate-700 mb-1">WhatsApp Dukungan</label>
                    <x-phone-input wire:model="support_whatsapp" id="support-whatsapp" />
                    @error('support_whatsapp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Trial Default (Hari)</label>
                        <input type="number" min="0" wire:model="default_trial_days" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Masa Tenggang (Hari)</label>
                        <input type="number" min="0" wire:model="grace_period_days" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                </div>
            </div>
        </x-card>

        <x-card rounded="rounded-2xl">
            <div class="space-y-4 text-xs" x-data="{ defaults: $wire.entangle('useMidtransDefaults') }">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Metode Pembayaran Midtrans</h2>
                    <p class="mt-1 text-slate-500">Berlaku untuk checkout langganan baru di semua toko. Hanya metode yang aktif di akun Midtrans yang dapat digunakan.</p>
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" x-model="defaults" class="rounded border-slate-300 text-primary-600">
                    <span class="font-semibold text-slate-800">Ikuti pengaturan dasbor Midtrans</span>
                </label>
                <div x-show="!defaults" x-cloak class="space-y-4">
                    @foreach (\App\Services\MidtransService::PAYMENT_METHODS as $group => $methods)
                        <fieldset>
                            <legend class="mb-2 font-semibold text-slate-700">{{ $group }}</legend>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                                @foreach ($methods as $code => $label)
                                    <label class="flex items-center gap-2 cursor-pointer rounded-lg border border-slate-200 px-3 py-2">
                                        <input type="checkbox" wire:model="paymentMethods" value="{{ $code }}" class="rounded border-slate-300 text-primary-600">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                    @error('paymentMethods') <p class="text-rose-600">{{ $message }}</p> @enderror
                    @error('paymentMethods.*') <p class="text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-card>

        <x-card rounded="rounded-2xl">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Mode Pemeliharaan</h2>
            <div class="space-y-3 text-xs">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="maintenance_mode" class="rounded border-slate-300 text-rose-600" />
                    <span class="font-semibold text-slate-800">Aktifkan Banner Pemeliharaan Platform</span>
                </label>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pesan Pemeliharaan</label>
                    <textarea wire:model="maintenance_message" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                </div>
            </div>
        </x-card>

        <div class="flex justify-end">
            <x-button type="submit" variant="primary" icon="save" loading="saveSettings">
                Simpan Pengaturan Platform
            </x-button>
        </div>
    </form>
</div>
