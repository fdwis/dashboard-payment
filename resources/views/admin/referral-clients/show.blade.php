@extends('layouts.app')

@section('title', 'Detail Referral Parent - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_REFERRAL_MANAGE);
        $isLocked = (bool) data_get($referralData, 'code_referal_locked', data_get($referralData, 'has_transactions', false));
        $parentUrl = data_get($referralData, 'url_notify', data_get($referralData, 'notify_url', data_get($referralData, 'url')));
        $urlStatus = data_get($referralData, 'url_approval_status', data_get($referralData, 'notify_url_status', 'unknown'));
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Referral Parent</h1>
            <p class="text-muted mb-0">{{ \App\Support\UiValue::referralParentLabel($referralData, 'Referral Parent') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.referral-notify-configs.index', ['referal_client_id' => $referralClientId]) }}" class="btn btn-outline-primary">Lihat Config Anak</a>
            @if ($canManage)
                <a href="{{ route('admin.referral-clients.webhook-keys.index', $referralClientId) }}" class="btn btn-outline-primary">Signing Keys</a>
            @endif
            <a href="{{ route('admin.referral-clients.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama Client</dt><dd class="col-sm-9"><x-ui-value :value="\App\Support\UiValue::clientName(data_get($referralData, 'client_name'), data_get($referralData, 'client_id'))" fallback="Belum diatur" /></dd>
                <dt class="col-sm-3">Client ID</dt><dd class="col-sm-9"><x-ui-value :value="data_get($referralData, 'client_id')" /></dd>
                <dt class="col-sm-3">Kode Referal</dt>
                <dd class="col-sm-9">
                    <x-ui-value :value="data_get($referralData, 'code_referal')" />
                    @if ($isLocked)<x-badge status="warning" class="ms-1">Terkunci</x-badge>@endif
                </dd>
                <dt class="col-sm-3">Status URL</dt><dd class="col-sm-9"><x-ui-value :value="$urlStatus" type="badge" /></dd>
                <dt class="col-sm-3">URL Induk</dt><dd class="col-sm-9"><x-ui-value :value="$parentUrl" fallback="Belum diatur" /></dd>
                <dt class="col-sm-3">Config Anak</dt><dd class="col-sm-9"><x-ui-value :value="data_get($referralData, 'notify_configs_count', data_get($referralData, 'children_count'))" fallback="Belum ada config" /></dd>
            </dl>
        </div>
    </div>

    @if ($isLocked)
        <x-alert variant="warning" :dismissible="false">Kode referal terkunci karena sudah ada tagihan/transaksi.</x-alert>
    @endif

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca data referral parent. Perubahan kode referal dan URL induk hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    @if ($canManage)
        @unless ($isLocked)
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Ubah Kode Referal</h2>
                <form method="POST" action="{{ route('admin.referral-clients.update', $referralClientId) }}" novalidate
                      data-confirm="Perubahan kode referal akan memengaruhi mapping client dan transaksi berikutnya."
                      data-confirm-title="Ubah kode referal?"
                      data-confirm-confirm-label="Simpan"
                      data-confirm-variant="primary">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label for="code_referal" class="form-label">Kode Referal</label>
                        <input id="code_referal" name="code_referal" type="text" inputmode="numeric" maxlength="6"
                               value="{{ old('code_referal', data_get($referralData, 'code_referal')) }}" required
                               class="form-control @error('code_referal') is-invalid @enderror"
                               @error('code_referal') aria-describedby="code_referal-error" @enderror>
                        <x-form-error name="code_referal" />
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan...">Simpan</button>
                </form>
            </div>
        </div>
        @endunless

        <div class="card border-danger">
            <div class="card-body">
                <h2 class="h5 mb-3">URL Webhook Induk</h2>
                <form method="POST" action="{{ route('admin.referral-clients.notify-url.update', $referralClientId) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="url" class="form-label">URL Induk</label>
                        <input id="url" name="url" type="url" value="{{ old('url', $parentUrl) }}" required maxlength="255"
                               class="form-control @error('url') is-invalid @enderror"
                               @error('url') aria-describedby="url-error" @enderror>
                        <p class="form-text">URL induk menjadi fallback jika URL anak tidak aktif. Wajib lolos kebijakan URL Gateway.</p>
                        <x-form-error name="url" />
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan...">Simpan URL Induk</button>
                </form>

                @if ($parentUrl)
                    <form method="POST" action="{{ route('admin.referral-clients.notify-url.destroy', $referralClientId) }}" class="mt-3"
                          data-confirm="Mencabut URL induk akan menonaktifkan fallback webhook untuk seluruh config anak."
                          data-confirm-title="Cabut URL induk?"
                          data-confirm-confirm-label="Cabut URL"
                          data-confirm-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">Cabut URL Induk</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <x-confirm-assets />
@endsection
