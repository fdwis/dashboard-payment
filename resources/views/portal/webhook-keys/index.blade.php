@extends('layouts.app')

@section('title', 'Webhook Signing Keys - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Webhook Signing Keys</h1>
            <p class="text-muted mb-0">{{ $referralParentLabel ?? 'Referral parent terpilih' }}</p>
        </div>
        <a href="{{ route('portal.referral-notify-configs.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card mb-3">
        <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <p class="text-muted mb-0">Terbitkan signing key baru. Secret hanya ditampilkan sekali saat penerbitan; aktivasi tidak menampilkan secret. Untuk rotasi, terbitkan key baru, simpan secret, lalu aktifkan key baru.</p>
            <form method="POST" action="{{ route('portal.referral-clients.webhook-keys.store', $parentId) }}"
                  data-confirm="Signing key baru akan diterbitkan dan secret-nya hanya ditampilkan sekali."
                  data-confirm-title="Terbitkan signing key?"
                  data-confirm-confirm-label="Terbitkan"
                  data-confirm-variant="primary">
                @csrf
                <button type="submit" class="btn btn-primary">Terbitkan Key</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th>Key ID</th><th>Status</th><th>Dibuat</th><th>Diaktivasi</th><th class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php
                        $keyId = data_get($item, 'key_id', data_get($item, 'id'));
                        $status = data_get($item, 'status', 'unknown');
                        $isRevoked = $status === 'revoked';
                    @endphp
                    <tr>
                        <td><x-ui-value :value="$keyId" fallback="Tidak tersedia" /></td>
                        <td><x-ui-value :value="$status" type="badge" /></td>
                        <td><x-ui-value :value="data_get($item, 'created_at')" type="datetime" fallback="Tidak tersedia" /></td>
                        <td><x-ui-value :value="data_get($item, 'activated_at')" type="datetime" fallback="Belum diaktivasi" /></td>
                        <td class="text-end">
                            @if (! $isRevoked && $keyId !== null)
                                <form method="POST" action="{{ route('portal.webhook-keys.activate', $keyId) }}" class="d-inline"
                                      data-confirm="Aktivasi akan mengaktifkan key ini. Secret tidak ditampilkan lagi; untuk rotasi, terbitkan key baru lalu simpan secret sebelum aktivasi."
                                      data-confirm-title="Aktivasi/rotasi key?"
                                      data-confirm-confirm-label="Aktivasi"
                                      data-confirm-variant="warning">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning">Aktivasi / Rotasi</button>
                                </form>
                                <form method="POST" action="{{ route('portal.webhook-keys.revoke', $keyId) }}" class="d-inline"
                                      data-confirm="Key yang dicabut tidak dapat digunakan lagi untuk verifikasi webhook."
                                      data-confirm-title="Cabut signing key?"
                                      data-confirm-confirm-label="Cabut"
                                      data-confirm-variant="danger">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cabut</button>
                                </form>
                            @else
                                <span class="text-muted small">Tidak ada aksi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Belum ada signing key" description="Terbitkan signing key untuk referral parent ini." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
<x-confirm-assets />
@endsection
