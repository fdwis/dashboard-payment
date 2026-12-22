@extends('layouts.app')

@section('title', 'Detail IP Whitelist — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_IP_WHITELIST_MANAGE);
        $status = data_get($entryData, 'status', 'unknown');
        $isInactive = in_array($status, ['inactive', 'revoked'], true);
    @endphp
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Detail IP Whitelist</h1>
            <p class="text-muted mb-0">{{ data_get($entryData, 'cidr', 'Detail entri IP whitelist') }}</p>
        </div>
        <a href="{{ route('admin.ip-whitelists.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <x-alert variant="warning" :dismissible="false">
        Penegakan IP whitelist belum aktif (enforcement_active: {{ ! empty($entryData['enforcement_active']) ? 'true' : 'false' }}).
    </x-alert>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca entri IP whitelist. Perubahan entri hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">CIDR</dt><dd class="col-sm-9"><x-ui-value :value="data_get($entryData, 'cidr')" fallback="Tidak tersedia" /></dd>
                <dt class="col-sm-3">Label</dt><dd class="col-sm-9"><x-ui-value :value="data_get($entryData, 'label')" fallback="Belum diisi" /></dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><x-ui-value :value="$status" type="badge" /></dd>
            </dl>
        </div>
    </div>

    @if ($canManage && ! $isInactive)
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Ubah Entri</h2>
                <form method="POST" action="{{ route('admin.ip-whitelists.update', $entryId) }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label for="cidr" class="form-label">CIDR</label>
                        <input id="cidr" name="cidr" type="text" value="{{ old('cidr', data_get($entryData, 'cidr')) }}" required maxlength="64"
                               class="form-control @error('cidr') is-invalid @enderror">
                        <x-form-error name="cidr" />
                    </div>
                    <div class="mb-3">
                        <label for="label" class="form-label">Label</label>
                        <input id="label" name="label" type="text" value="{{ old('label', data_get($entryData, 'label')) }}" maxlength="255"
                               class="form-control @error('label') is-invalid @enderror">
                        <x-form-error name="label" />
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan…">Simpan</button>
                </form>
            </div>
        </div>

        <div class="card border-danger">
            <div class="card-body">
                <h2 class="h5 text-danger mb-2">Nonaktifkan Entri</h2>
                <p class="text-muted mb-3">Revoke menonaktifkan entri tanpa menghapus data secara permanen.</p>
                <form method="POST" action="{{ route('admin.ip-whitelists.destroy', $entryId) }}"
                      data-confirm="Entri IP whitelist akan dinonaktifkan tanpa hard delete."
                      data-confirm-title="Nonaktifkan entri?"
                      data-confirm-confirm-label="Nonaktifkan"
                      data-confirm-variant="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Nonaktifkan</button>
                </form>
            </div>
        </div>
    @endif
<x-confirm-assets />
@endsection
