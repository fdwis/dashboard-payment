<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('assets/images/logo/favicon-umj.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('assets/images/logo/favicon-umj.png') }}" type="image/png" sizes="71x72">
<link rel="icon" href="{{ asset('assets/images/logo/favicon-umj.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('assets/images/logo/apple-touch-icon-umj.png') }}" sizes="177x180">
<link rel="stylesheet" href="{{ asset('assets/fonts/inter/inter.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/phosphor/duotone/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/tabler-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style-preset.css') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('styles')
