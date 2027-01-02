<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'SEMAPON') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/semapon-favicon.svg') }}">

    <!-- PWA / Mobile Theme Meta -->
    <meta name="theme-color" content="#2563eb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    @if (request()->routeIs('home', 'tracking.lookup', 'tracking.show', 'login', 'register', 'verification.notice', 'password.request', 'password.reset', 'stores.create', 'terms', 'privacy', 'help'))
        <link rel="preload" href="{{ asset('assets/fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        <style>
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 100 900;
                font-display: swap;
                src: url("{{ asset('assets/fonts/inter-latin.woff2') }}") format('woff2');
            }
        </style>
    @else
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @endif

    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="h-full text-slate-800 font-sans selection:bg-primary-100 selection:text-primary-800">
    {{ $slot }}

    @auth
        <livewire:auth.confirm-action />
    @endauth
    <x-toast />
    <x-confirm-dialog />

    @livewireScripts
    @stack('scripts')
</body>
</html>
