@props(['preview' => false, 'isOwner' => false, 'imageUrl' => null])

<div class="space-y-4 p-5 sm:space-y-6 sm:p-8 text-slate-900 [overflow-wrap:anywhere]">
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" alt="" loading="lazy" class="mx-auto w-full max-h-36 rounded-xl object-contain sm:max-h-48" />
    @endif
    <h2 @unless ($preview) id="plan-limit-title" @endunless class="text-xl sm:text-2xl font-bold tracking-tight" x-text="copy.title"></h2>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm sm:px-5 sm:py-4 sm:text-base">
        <span class="font-medium" x-text="copy.labels[feature]"></span>
        <span class="font-semibold text-primary-700" x-text="limit > 0 ? copy.maximum + ' ' + limit.toLocaleString('id-ID') + (feature === 'report_days' ? ' ' + copy.days : '') : copy.unavailable"></span>
    </div>

    <div @unless ($preview) id="plan-limit-description" @endunless class="space-y-2 text-sm sm:text-base sm:space-y-3 leading-relaxed sm:leading-relaxed text-slate-600">
        <p x-show="feature === 'report_days' && !infoOnly" class="whitespace-pre-line" x-text="copy.report"></p>
        <p class="whitespace-pre-line" x-text="owner ? copy.owner : copy.staff"></p>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2 text-center">
        @if ($preview)
            <x-button variant="ghost" class="max-w-full h-auto min-h-10 py-2 sm:min-h-11 sm:text-base" tabindex="-1"><span x-text="copy.back"></span></x-button>
            <x-button x-show="owner" class="max-w-full h-auto min-h-10 py-2 sm:min-h-11 sm:text-base" tabindex="-1"><span x-text="copy.compare"></span></x-button>
        @else
            <x-button variant="ghost" class="max-w-full h-auto min-h-10 py-2 sm:min-h-11 sm:text-base" x-on:click="$el.closest('dialog').close()" autofocus><span x-text="copy.back"></span></x-button>
            @if ($isOwner)
                <x-button :href="route('subscriptions.index')" class="max-w-full h-auto min-h-10 py-2 sm:min-h-11 sm:text-base"><span x-text="copy.compare"></span></x-button>
            @endif
        @endif
    </div>
</div>
