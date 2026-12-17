@include('errors.partials.page', [
    'status' => $status,
    'title' => $title,
    'message' => $message,
    'requestId' => $requestId ?? null,
    'actionUrl' => url('/'),
    'actionLabel' => 'Kembali ke Dashboard',
])
