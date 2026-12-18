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

    <div class="auth-main">
        <div class="auth-wrapper v1">
            <div class="auth-form">
                <main id="main-content" class="w-100 d-flex flex-column align-items-center" tabindex="-1">
                    <div class="card my-5">
                        <div class="card-body">
                            <div class="text-center mb-4">
                                <a href="{{ url('/') }}" class="d-inline-block">
                                    <img src="{{ asset('assets/images/logo/logo_umj.png') }}" width="80" height="81" alt="{{ config('app.name') }}" class="img-fluid auth-logo" data-logo data-logo-light="{{ asset('assets/images/logo/logo_umj.png') }}" data-logo-dark="{{ asset('assets/images/logo/logo_umj.png') }}">
                                </a>
                            </div>

                            @include('layouts.partials.flash')

                            @yield('content')
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    @include('layouts.partials.theme-settings')

    <script src="{{ asset('assets/js/icon/custom-font.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
