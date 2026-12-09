<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/fonts/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/fonts/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style-preset.css') }}">
    @vite('resources/js/app.js')
    @stack('styles')
</head>
<body data-pc-preset="preset-1" data-pc-layout="horizontal" data-pc-direction="ltr" data-pc-theme="light">
    <header class="navbar navbar-expand-lg bg-white border-bottom">
        <div class="container-fluid px-3 px-lg-4">
            <a class="navbar-brand d-flex align-items-center gap-2 text-primary fw-semibold" href="{{ route('home') }}">
                <img src="{{ asset('assets/images/logo-dark.svg') }}" alt="" width="110" height="32">
                <span class="visually-hidden">{{ config('app.name') }}</span>
            </a>
            <span class="text-muted small">Payment Gateway Dashboard</span>
        </div>
    </header>

    <main class="container py-4 py-lg-5">
        @yield('content')
    </main>

    <footer class="container pb-4 text-center text-muted small">
        {{ config('app.name') }}
    </footer>
</body>
</html>
