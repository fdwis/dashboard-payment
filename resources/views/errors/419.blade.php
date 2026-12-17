@include('errors.partials.page', [
    'status' => 419,
    'title' => 'Sesi Formulir Kedaluwarsa',
    'message' => 'Sesi formulir telah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Kembali ke Dashboard',
])
