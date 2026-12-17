<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title', config('app.name'))</title>
    @include('layouts.partials.head')
</head>
<body class="bg-body-tertiary auth-shell">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <main id="main-content" class="container py-5" tabindex="-1">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="text-center mb-4">
                    <img src="{{ asset('assets/images/logo-dark.svg') }}" alt="Dashboard Payment" height="36">
                </div>

                @include('layouts.partials.flash')

                @yield('content')
            </div>
        </div>
    </main>

    <script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
