<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title', config('app.name'))</title>
    @include('layouts.partials.head')
</head>
<body data-pc-preset="preset-1" data-pc-layout="vertical" data-pc-direction="ltr" data-pc-theme="light">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    @include('layouts.partials.header')

    <div class="container-fluid px-3 px-lg-4 py-3">
        <div class="row g-3">
            @hasSection('navigation')
                <aside class="col-12 col-lg-3 col-xl-2" aria-label="Navigasi utama">
                    <nav class="card">
                        <div class="card-body p-2">
                            @yield('navigation')
                        </div>
                    </nav>
                </aside>
                <main id="main-content" class="col-12 col-lg-9 col-xl-10" tabindex="-1">
            @else
                <main id="main-content" class="col-12" tabindex="-1">
            @endif
                @include('layouts.partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    <footer class="container-fluid px-3 px-lg-4 py-3 text-muted small border-top">
        {{ config('app.name') }}
    </footer>

    <x-confirm-modal />

    <script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
