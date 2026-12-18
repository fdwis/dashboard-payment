@extends('layouts.app')

@section('title', 'Detail Referral Notify Config — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE);
        $status = data_get($configData, 'status', 'unknown');
        $isArchived = in_array($status, ['archived', 'inactive'], true);
    @endphp
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Detail Referral Notify Config</h1>
            <p class="text-muted mb-0">ID: {{ $configId }}</p>
        </div>
        <a href="{{ route('admin.referral-notify-configs.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Referral Client</dt><dd class="col-sm-9">{{ data_get($configData, 'referal_client_id', '—') }}</dd>
                <dt class="col-sm-3">Jenis Pembayaran</dt><dd class="col-sm-9">{{ data_get($configData, 'jenis_pembayaran_id', '—') }}</dd>
                <dt class="col-sm-3">Nama Tampilan</dt><dd class="col-sm-9">{{ data_get($configData, 'display_name', '—') }}</dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><x-badge :status="$status">{{ $status }}</x-badge></dd>
                <dt class="col-sm-3">URL Anak</dt><dd class="col-sm-9">{{ $childUrl ?: '—' }}</dd>
                <dt class="col-sm-3">URL Induk (Fallback)</dt><dd class="col-sm-9">{{ $parentUrl ?: '—' }}</dd>
                <dt class="col-sm-3">URL Efektif</dt><dd class="col-sm-9">{{ $effectiveUrl ?: '—' }}</dd>
                <dt class="col-sm-3">Status Approval URL</dt><dd class="col-sm-9">{{ $approvalStatus ?: '—' }}</dd>
            </dl>
            <p class="small text-muted mt-3 mb-0">Jika URL anak kosong atau tidak aktif, URL efektif menggunakan URL induk sebagai fallback.</p>
        </div>
    </div>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca konfigurasi referral notify. Perubahan konfigurasi dan URL hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    @if ($canManage)
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Ubah Config</h2>
                <form method="POST" action="{{ route('admin.referral-notify-configs.update', $configId) }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label for="display_name" class="form-label">Nama Tampilan</label>
                        <input id="display_name" name="display_name" type="text" value="{{ old('display_name', data_get($configData, 'display_name')) }}" required maxlength="255"
                               class="form-control @error('display_name') is-invalid @enderror">
                        <x-form-error name="display_name" />
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan…">Simpan</button>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">URL Webhook Anak</h2>
                <form method="POST" action="{{ route('admin.referral-notify-configs.notify-url.update', $configId) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="url" class="form-label">URL Anak</label>
                        <input id="url" name="url" type="url" value="{{ old('url', $childUrl) }}" required maxlength="2048"
                               class="form-control @error('url') is-invalid @enderror">
                        <p class="form-text">URL harus lolos kebijakan URL Gateway; kegagalan validasi akan dikembalikan sebagai error field.</p>
                        <x-form-error name="url" />
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan…">Simpan URL Anak</button>
                </form>
                @if ($childUrl)
                    <form method="POST" action="{{ route('admin.referral-notify-configs.notify-url.destroy', $configId) }}" class="mt-3"
                          data-confirm="Mencabut URL anak akan mengembalikan penggunaan URL induk sebagai fallback."
                          data-confirm-title="Cabut URL anak?"
                          data-confirm-confirm-label="Cabut URL"
                          data-confirm-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">Cabut URL Anak</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3">Arsip / Restore Config</h2>
                @if ($isArchived)
                    <p class="text-muted mb-3">Config berstatus arsip. Restore akan mengaktifkan kembali config.</p>
                    <form method="POST" action="{{ route('admin.referral-notify-configs.restore', $configId) }}"
                          data-confirm="Restore akan mengaktifkan kembali config referral notify ini."
                          data-confirm-title="Restore config?"
                          data-confirm-confirm-label="Restore"
                          data-confirm-variant="primary">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary">Restore Config</button>
                    </form>
                @else
                    <p class="text-muted mb-3">Arsip tidak menghapus data secara permanen; config dapat di-restore kembali.</p>
                    <form method="POST" action="{{ route('admin.referral-notify-configs.destroy', $configId) }}"
                          data-confirm="Config akan diarsipkan dan tidak aktif untuk pengiriman webhook."
                          data-confirm-title="Arsipkan config?"
                          data-confirm-confirm-label="Arsipkan"
                          data-confirm-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">Arsipkan Config</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
    <x-confirm-assets />
@endsection
