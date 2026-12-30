@props(['tinted' => true])

<x-status-badge :tinted="$tinted" {{ $attributes }}>{{ $slot }}</x-status-badge>
