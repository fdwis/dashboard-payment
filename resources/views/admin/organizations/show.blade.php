@extends('layouts.app')

@section('title', 'Detail Organisasi — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $isLocked = (bool) data_get($organizationData, 'code_referal_locked', data_get($organizationData, 'has_transactions', false));
        $status = data_get($organizationData, 'status', 'unknown');
        $isInactive = in_array($status, ['inactive', 'revoked'], true);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Organisasi</h1>
            <p class="text-muted mb-0">{{ data_get($organizationData, 'name', 'Identitas organisasi') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.organizations.users.index', $organizationId) }}" class="btn btn-outline-primary">User Eksternal</a>
            <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
        </div>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Ringkasan</h2>
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'name')" /></dd>
                <dt class="col-sm-3">Kode Referal</dt>
                <dd class="col-sm-9">
                    <x-ui-value :value="data_get($organizationData, 'code_referal')" />
                    @if ($isLocked)
                        <x-badge status="warning" class="ms-1">Terkunci</x-badge>
                    @endif
                </dd>
                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9"><x-ui-value :value="$status" type="badge" /></dd>
                <dt class="col-sm-3">OAuth Client</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'oauth_client_id', data_get($organizationData, 'oauth_client.client_id', data_get($organizationData, 'client_id')))" /></dd>
                <dt class="col-sm-3">Referral Parent</dt>
                <dd class="col-sm-9"><x-ui-value :value="\App\Support\UiValue::referralParentLabel($referralParentData, $referralParentId ?? 'Belum diatur')" fallback="Belum diatur" /></dd>
            </dl>
        </div>
    </div>

    @if ($isLocked)
        <x-alert variant="warning" :dismissible="false">
            Kode referal terkunci karena sudah ada tagihan/transaksi. Koreksi paksa hanya melalui prosedur CLI Gateway.
        </x-alert>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Ubah Organisasi</h2>
            <form method="POST" action="{{ route('admin.organizations.update', $organizationId) }}" novalidate
                  data-confirm="Perubahan nama atau kode referal akan memengaruhi identitas organisasi di Payment Gateway."
                  data-confirm-title="Simpan perubahan organisasi?"
                  data-confirm-confirm-label="Simpan"
                  data-confirm-variant="primary">
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label for="name" class="form-label">Nama Organisasi</label>
                    <input id="name" name="name" type="text" value="{{ old('name', data_get($organizationData, 'name')) }}" required maxlength="255"
                           class="form-control @error('name') is-invalid @enderror">
                    <x-form-error name="name" />
                </div>

                <div class="mb-4">
                    <label for="code_referal" class="form-label">Kode Referal</label>
                    <input id="code_referal" name="code_referal" type="text" inputmode="numeric" maxlength="6"
                           value="{{ old('code_referal', data_get($organizationData, 'code_referal')) }}" required
                           class="form-control @error('code_referal') is-invalid @enderror">
                    <x-form-error name="code_referal" />
                </div>

                <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan…">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    @if (! $isInactive)
        <div class="card border-danger">
            <div class="card-body">
                <h2 class="h5 text-danger mb-2">Revoke Organisasi</h2>
                <p class="text-muted mb-3">
                    Revoke menonaktifkan organisasi dan OAuth client tanpa menghapus data. Portal tenant langsung diblokir dan tidak ada reaktivasi otomatis.
                </p>
                <form method="POST" action="{{ route('admin.organizations.destroy', $organizationId) }}"
                      data-confirm="Revoke akan menonaktifkan organisasi dan OAuth client. Portal tenant langsung diblokir."
                      data-confirm-title="Revoke organisasi?"
                      data-confirm-confirm-label="Revoke"
                      data-confirm-variant="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Revoke Organisasi</button>
                </form>
            </div>
        </div>
    @endif
<x-confirm-assets />
@endsection
