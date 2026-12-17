@include('errors.partials.page', [
    'status' => 500,
    'title' => 'Terjadi Kesalahan',
    'message' => 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat lagi.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Kembali ke Dashboard',
])
