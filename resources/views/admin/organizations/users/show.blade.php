@extends('layouts.app')

@section('title', 'Detail User Eksternal — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $status = data_get($userData, 'status', 'unknown');
        $isActive = $status === 'active';
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Detail User Eksternal</h1>
            <p class="text-muted mb-0">Organisasi: {{ $organizationName ?? 'Organisasi' }} &middot; User: {{ data_get($userData, 'name', 'User') }}</p>
        </div>
        <a href="{{ route('admin.organizations.users.index', $organizationId) }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama</dt><dd class="col-sm-9"><x-ui-value :value="data_get($userData, 'name')" fallback="Tidak tersedia" /></dd>
                <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><x-ui-value :value="data_get($userData, 'email')" fallback="Tidak tersedia" /></dd>
                <dt class="col-sm-3">Role Organisasi</dt><dd class="col-sm-9"><x-ui-value :value="data_get($userData, 'organization_role') ? \App\Support\UiValue::statusLabel(data_get($userData, 'organization_role')) : null" fallback="Tidak tersedia" /></dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><x-ui-value :value="$status" type="badge" /></dd>
                <dt class="col-sm-3">Email Terverifikasi</dt><dd class="col-sm-9">{{ data_get($userData, 'email_verified_at') ?: 'Belum' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-2">Ubah Status User</h2>
            <p class="text-muted mb-3">Status nonaktif mencegah user mengakses portal tanpa menghapus akun.</p>
            <form method="POST" action="{{ route('admin.users.status.update', $userId) }}"
                  data-confirm="{{ $isActive ? 'Menonaktifkan user akan memblokir akses user ke portal.' : 'Mengaktifkan kembali user akan memberi akses portal sesuai role.' }}"
                  data-confirm-title="{{ $isActive ? 'Nonaktifkan user?' : 'Aktifkan user?' }}"
                  data-confirm-confirm-label="{{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}"
                  data-confirm-variant="{{ $isActive ? 'danger' : 'primary' }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $isActive ? 'inactive' : 'active' }}">
                <button type="submit" class="btn {{ $isActive ? 'btn-outline-danger' : 'btn-outline-primary' }}">
                    {{ $isActive ? 'Nonaktifkan User' : 'Aktifkan User' }}
                </button>
            </form>
        </div>
    </div>
<x-confirm-assets />
@endsection
