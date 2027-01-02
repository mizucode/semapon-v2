@props(['auth' => false])

<div class="relative">
    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center gap-2 text-sm font-medium tabular-nums {{ $auth ? 'text-[var(--ink)]' : 'text-slate-700' }}">
        <svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true" class="rounded-sm ring-1 ring-black/10">
            <path fill="white" d="M0 0h18v12H0z"/>
            <path fill="#e11d2e" d="M0 0h18v6H0z"/>
        </svg>
        <span class="border-r border-slate-300 pr-2">+62</span>
    </span>
    <input type="tel" inputmode="tel" autocomplete="tel-national" placeholder="81234567890"
        aria-invalid="{{ $errors->has($attributes->wire('model')->value()) ? 'true' : 'false' }}"
        x-on:input.capture="
            const compact = $el.value.replace(/[\s().-]+/g, '');
            const match = compact.match(/^(?:\+?62)?0?(8[0-9]*)$/);
            if (match && $el.value !== match[1]) $el.value = match[1];
        "
        {{ $attributes->class([
            'pl-24!',
            'auth-field' => $auth,
            'block w-full rounded-lg border border-slate-200 py-2.5 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden aria-invalid:border-rose-400' => ! $auth,
        ]) }}>
</div>
