@props(['feature', 'limit'])

<button type="button" aria-haspopup="dialog"
    @click="$dispatch('plan-limit', { feature: '{{ $feature }}', limit: {{ $limit }}, infoOnly: true })"
    {{ $attributes->class('inline-flex items-center gap-1.5 font-semibold text-primary-700 hover:underline cursor-pointer') }}>
    <i data-lucide="lock" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
    {{ $slot }}
</button>
