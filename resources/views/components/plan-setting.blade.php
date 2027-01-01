@props(['feature', 'allowed'])

<div>
    @unless ($allowed)
        <span class="mb-1 inline-flex items-center gap-1 rounded-md bg-primary-50 px-2 py-0.5 text-2xs font-semibold text-primary-700">
            <i data-lucide="eye" class="h-3.5 w-3.5" aria-hidden="true"></i>
            Pratinjau Pro
        </span>
    @endunless
    {{ $slot }}
</div>
