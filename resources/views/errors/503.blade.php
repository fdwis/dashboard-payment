@include('errors.partials.page', [
    'status' => 503,
    'title' => 'Layanan Tidak Tersedia',
    'message' => 'Layanan sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Kembali ke Dashboard',
])
