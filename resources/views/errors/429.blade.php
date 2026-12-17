<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terlalu Banyak Permintaan — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/fonts/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style-preset.css') }}">
</head>
<body class="bg-body-tertiary">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-body p-4 text-center">
                        <p class="text-muted mb-1">HTTP 429</p>
                        <h1 class="h4 mb-3">Terlalu Banyak Permintaan</h1>
                        <p class="mb-4" role="alert">
                            {{ isset($exception) ? $exception->getMessage() : 'Terlalu banyak percobaan. Silakan coba lagi nanti.' }}
                        </p>
                        <a href="{{ url('/login') }}" class="btn btn-primary">Kembali ke Halaman Masuk</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
