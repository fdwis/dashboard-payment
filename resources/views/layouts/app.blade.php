<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title', config('app.name'))</title>
    @include('layouts.partials.head')
</head>
<body
    data-pc-preset="preset-1"
    data-pc-sidebar-caption="true"
    data-pc-layout="vertical"
    data-pc-direction="ltr"
    data-pc-theme_contrast="false"
    data-pc-theme="light"
>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    @include('layouts.partials.sidebar')
    @include('layouts.partials.header')
    @include('layouts.partials.sandbox-banner')

    <div class="pc-container">
        <div class="pc-content">
            <main id="main-content" tabindex="-1">
                @include('layouts.partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials.footer')
    @include('layouts.partials.theme-settings')

    <script src="{{ asset('assets/js/icon/custom-font.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
