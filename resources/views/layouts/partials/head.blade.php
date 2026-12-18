<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('assets/fonts/inter/inter.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/phosphor/duotone/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/tabler-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style-preset.css') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('styles')
