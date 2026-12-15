<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Elite Operates | Property Management System')</title>
    <meta name="description" content="Professional property management system for Elite Operates">

    {{-- PWA & iOS Meta Tags --}}
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/appleiconshortcut.jpeg') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Elite Operates">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#8B4513">
    <meta name="msapplication-TileColor" content="#8B4513">

    {{-- Plus Jakarta Sans Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 antialiased font-sans text-stone-900 overflow-x-hidden">
    @yield('body')

    @include('components.toast')
    @include('components.confirm-dialog')

    @if (session('toast'))
        <script>
            document.addEventListener('alpine:init', () => {
                queueMicrotask(() => {
                    Alpine.store('toast').show(@json(session('toast')['type']), @json(session('toast')['message']));
                });
            });
        </script>
    @endif

    @stack('scripts')
</body>
</html>
