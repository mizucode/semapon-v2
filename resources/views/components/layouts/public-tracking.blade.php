@props([
    'title' => 'Status Servis HP',
    'storeName' => 'SEMAPON Servis',
    'storePhone' => null,
    'storeLogo' => null,
])

@push('meta')
    <meta name="robots" content="noindex, nofollow">
@endpush

<x-layouts.landing :title="$title.' — '.$storeName">
    {{ $slot }}
</x-layouts.landing>
