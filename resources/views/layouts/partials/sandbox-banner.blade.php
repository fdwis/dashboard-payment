@if (! empty($sandboxBanner))
    <div class="alert alert-warning border-warning rounded-0 mb-0 py-2" role="status" aria-live="polite" data-sandbox-banner>
        <div class="container-fluid d-flex flex-wrap align-items-center gap-2">
            <strong class="badge bg-warning text-dark">SANDBOX</strong>
            <span>Anda berada di <strong>Portal Sandbox</strong>. Data sandbox dapat direset sewaktu-waktu.</span>

            @if (! empty($sandboxBanner['unavailable']))
                <span class="ms-md-auto">Informasi reset terakhir belum dapat dimuat.</span>
            @elseif (! empty($sandboxBanner['last_reset_at']))
                <span class="ms-md-auto">
                    Reset terakhir:
                    <time datetime="{{ $sandboxBanner['last_reset_at'] }}" title="{{ $sandboxBanner['last_reset_at'] }}">
                        {{ \App\Support\UiValue::datetime($sandboxBanner['last_reset_at'], 'Belum tersedia') }}
                    </time>
                    &mdash;
                    @if (! empty($sandboxBanner['last_reset_reason']))
                        {{ $sandboxBanner['last_reset_reason'] }}
                    @else
                        Belum ada alasan reset.
                    @endif
                </span>
            @else
                <span class="ms-md-auto">Belum ada riwayat reset sandbox.</span>
            @endif
        </div>
    </div>
@endif
