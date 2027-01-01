@props(['field' => 'password', 'autocomplete' => 'new-password', 'label' => null])
@php
    $confirm = $field === 'password_confirmation';
    $label ??= $confirm ? 'Konfirmasi kata sandi' : 'Kata sandi';
    $english = $confirm ? 'Confirm password' : 'Password';
@endphp

<div>
    <label for="{{ $field }}" class="auth-label" x-text="en ? @js($english) : @js($label)">{{ $label }}</label>
    <div class="relative" x-data="{ show: false }">
        <input type="password" :type="show ? 'text' : 'password'" wire:model="{{ $field }}" id="{{ $field }}" autocomplete="{{ $autocomplete }}"
            required {{ $attributes->only('autofocus') }} class="auth-field" style="padding-right: 3rem" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
            @if ($autocomplete === 'new-password' && ! $confirm)
                :placeholder="en ? 'At least 8 characters' : 'Minimal 8 karakter'"
            @endif
        >
        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 grid w-12 cursor-pointer place-items-center text-[var(--muted)] hover:text-[var(--accent)]"
            :aria-label="en ? (show ? 'Hide password' : 'Show password') : (show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi')" aria-controls="{{ $field }}">
            <span x-show="!show"><i data-lucide="eye" class="size-5"></i></span>
            <span x-show="show" x-cloak><i data-lucide="eye-off" class="size-5"></i></span>
        </button>
    </div>
    @error($field)
        <p role="alert" class="auth-error">{{ $message }}</p>
    @enderror
</div>
