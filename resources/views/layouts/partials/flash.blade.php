<div class="mb-3" role="status" aria-live="polite">
    @foreach (['success' => 'success', 'status' => 'info', 'warning' => 'warning', 'error' => 'danger'] as $sessionKey => $variant)
        @if (session()->has($sessionKey))
            <div class="alert alert-{{ $variant }} alert-dismissible fade show mb-2" role="{{ in_array($variant, ['danger', 'warning'], true) ? 'alert' : 'status' }}"
                 @if (in_array($sessionKey, ['success', 'status'], true)) data-alert-autodismiss="8000" @endif>
                {{ session($sessionKey) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="alert alert-danger mb-2" role="alert">
            <p class="mb-1">Periksa kembali isian formulir.</p>
            @foreach ($errors->get('gateway') as $message)
                <p class="small mb-0">{{ $message }}</p>
            @endforeach
        </div>
    @endif
</div>
