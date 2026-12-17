@include('errors.partials.page', [
    'status' => 403,
    'title' => 'Akses Ditolak',
    'message' => 'Anda tidak memiliki akses untuk membuka halaman ini.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Kembali ke Dashboard',
])
