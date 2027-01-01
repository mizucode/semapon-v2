@props(['isOwner'])

@php
    $copy = \App\Services\PlanLimitCopy::current();
    $imageUrl = ! empty($copy['image_path']) ? asset('storage/'.$copy['image_path']) : null;
    unset($copy['image_path']);
    if (! $isOwner) {
        unset($copy['compare'], $copy['owner']);
    }
@endphp

<dialog
    x-data="{
        copy: @js($copy),
        owner: @js($isOwner),
        feature: '',
        limit: null,
        infoOnly: false,
        show(detail) {
            this.feature = detail.feature
            this.infoOnly = detail.infoOnly === true
            this.limit = detail.limit ?? null
            if (!this.$el.open) this.$el.showModal()
        }
    }"
    x-on:plan-limit.window="show($event.detail)"
    x-on:keydown.escape.stop.prevent="$el.close()"
    x-on:click.self="$el.close()"
    aria-labelledby="plan-limit-title"
    aria-describedby="plan-limit-description"
    class="m-auto w-[calc(100%-2rem)] max-w-xl max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50"
>
    <x-plan-limit-content :is-owner="$isOwner" :image-url="$imageUrl" />
</dialog>
