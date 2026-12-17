<div class="mb-3" role="status" aria-live="polite">
    @foreach (['success' => 'success', 'status' => 'info', 'warning' => 'warning', 'error' => 'danger'] as $sessionKey => $variant)
        @if (session()->has($sessionKey))
            <div class="alert alert-{{ $variant }} alert-dismissible fade show mb-2" role="alert">
                {{ session($sessionKey) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="alert alert-danger mb-2" role="alert">
            Periksa kembali isian formulir.
        </div>
    @endif
</div>
