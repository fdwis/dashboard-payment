@include('errors.partials.page', [
    'status' => 429,
    'title' => 'Terlalu Banyak Permintaan',
    'message' => isset($exception) ? $exception->getMessage() : 'Terlalu banyak percobaan. Silakan coba lagi nanti.',
    'actionUrl' => url('/login'),
    'actionLabel' => 'Kembali ke Halaman Masuk',
])
