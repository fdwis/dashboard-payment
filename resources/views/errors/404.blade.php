@include('errors.partials.page', [
    'status' => 404,
    'title' => 'Data Tidak Ditemukan',
    'message' => 'Halaman atau data yang Anda cari tidak ditemukan.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Kembali ke Dashboard',
])
