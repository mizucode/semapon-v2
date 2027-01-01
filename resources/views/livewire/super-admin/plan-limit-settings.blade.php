<div class="space-y-5">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Redaksi Batas Paket</h1>
        <p class="mt-1 text-sm text-slate-500">Atur pesan yang muncul saat pengguna mencapai batas paket atau memilih fitur yang belum tersedia. Berlaku untuk semua toko.</p>
    </div>

    <form wire:submit="saveSettings" class="grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
        <div class="min-w-0 space-y-4">
            <x-card rounded="rounded-2xl">
                <h2 class="text-sm font-bold text-slate-900">Gambar modal <span class="font-normal text-slate-500">(opsional)</span></h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">Tampil di atas judul untuk semua toko. Gunakan JPG, PNG, atau WebP maksimal 2 MB. Ukuran yang disarankan 1.024 × 384 piksel.</p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-within:ring-2 focus-within:ring-primary-500">
                        <i data-lucide="image-plus" class="h-4 w-4"></i>
                        {{ $imageUrl ? 'Ganti gambar' : 'Pilih gambar' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" wire:model="image" class="sr-only" x-on:click="$el.value = ''" />
                    </label>
                    @if ($imageUrl)
                        <button type="button" wire:click="clearImage" class="text-xs font-semibold text-rose-600">Hapus gambar</button>
                    @endif
                    @if ($savedImage && ($image || $removeImage))
                        <button type="button" wire:click="cancelImageChange" class="text-xs font-semibold text-primary-600">Batalkan perubahan gambar</button>
                    @endif
                </div>
                <x-loading target="image" size="sm" text="Mengunggah gambar..." />
                @error('image') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                @if ($image || ($savedImage && $removeImage))
                    <p class="mt-2 text-xs text-amber-700">Perubahan gambar berlaku setelah Anda menyimpan redaksi.</p>
                @endif
            </x-card>
            <x-card rounded="rounded-2xl">
                <h2 class="mb-4 text-sm font-bold text-slate-900">Isi modal</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($fields as $key => [$label, $max])
                        <div @class(['sm:col-span-2' => $max > 32])>
                            <label for="copy-{{ $key }}" class="mb-1.5 block text-xs font-semibold text-slate-700">{{ $label }}</label>
                            @if ($max > 100)
                                <textarea id="copy-{{ $key }}" wire:model="copy.{{ $key }}" maxlength="{{ $max }}" rows="3" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                            @else
                                <input id="copy-{{ $key }}" type="text" wire:model="copy.{{ $key }}" maxlength="{{ $max }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            @endif
                            @error('copy.'.$key) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card rounded="rounded-2xl">
                <details @if ($errors->has('copy.labels.*')) open @endif>
                    <summary class="cursor-pointer text-sm font-bold text-slate-900">Nama fitur di modal</summary>
                    <p class="mt-2 text-xs text-slate-500">Perubahan nama hanya tampil di modal. Atur kuota dan akses melalui <a class="font-semibold text-primary-600" href="{{ route('superadmin.plans') }}" wire:navigate>Paket &amp; Harga</a>.</p>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($labels as $key => $label)
                            <div>
                                <label for="label-{{ $key }}" class="mb-1 block text-xs font-semibold text-slate-700">{{ $label }}</label>
                                <input id="label-{{ $key }}" type="text" wire:model="copy.labels.{{ $key }}" maxlength="80" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                @error('copy.labels.'.$key) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </details>
            </x-card>
        </div>

        <div class="min-w-0 space-y-4 xl:sticky xl:top-4" x-data="{
            role: 'owner',
            feature: 'report_days',
            infoOnly: false,
            examples: @js(['orders' => 50, 'technicians' => 1, ...\App\Services\PlanAccess::defaults('free')]),
            get copy() { return this.$wire.copy },
            get owner() { return this.role === 'owner' },
            get limit() { return typeof this.examples[this.feature] === 'number' ? this.examples[this.feature] : null }
        }">
            <x-card rounded="rounded-2xl">
                <h2 class="text-sm font-bold text-slate-900">Pratinjau langsung</h2>
                <div class="my-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="text-xs font-semibold text-slate-700">Pengguna
                        <select x-model="role" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="owner">Pemilik toko</option>
                            <option value="staff">Staf dan teknisi</option>
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-700">Contoh fitur
                        <select x-model="feature" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            @foreach ($labels as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="rounded-xl bg-slate-900/40 p-3 sm:p-5">
                    <div class="pointer-events-none mx-auto max-w-xl rounded-2xl bg-white shadow-xl" inert>
                        <x-plan-limit-content :preview="true" :image-url="$imageUrl" />
                    </div>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-slate-500">Angka di atas hanya contoh. Modal di toko akan menggunakan batas paket yang berlaku.</p>
            </x-card>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button type="button" variant="outline" wire:click="restoreDefaults" loading="restoreDefaults" wire:confirm="Ganti isi formulir dengan redaksi bawaan? Perubahan baru berlaku setelah disimpan.">Pulihkan bawaan</x-button>
                <x-button type="submit" loading="saveSettings,image" icon="save">Simpan redaksi</x-button>
            </div>
            <p wire:dirty wire:target="copy" class="text-right text-xs text-amber-700">Perubahan belum disimpan.</p>
        </div>
    </form>
</div>
