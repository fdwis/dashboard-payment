@extends('layouts.app')

@section('title', 'Referral Parent — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_REFERRAL_MANAGE); @endphp
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Referral Parent</h1>
            <p class="text-muted mb-0">Mapping client OAuth ke kode referal dan konfigurasi URL webhook induk.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('admin.referral-clients.create') }}" class="btn btn-primary btn-sm">Tambah Referral Parent</a>
        @endif
    </div>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca data referral parent. Perubahan konfigurasi hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.referral-clients.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Client ID atau kode referal">
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100">Filter</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th>ID</th><th>Client ID</th><th>Kode Referal</th><th>Status URL</th><th>Config Anak</th><th class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'id', '—') }}</td>
                        <td>{{ data_get($item, 'client_id', '—') }}</td>
                        <td>{{ data_get($item, 'code_referal', '—') }}</td>
                        <td>{{ data_get($item, 'notify_url_status', data_get($item, 'approval_status', '—')) }}</td>
                        <td>{{ data_get($item, 'notify_configs_count', data_get($item, 'children_count', '—')) }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.referral-clients.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada referral parent" description="Data referral parent belum tersedia." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
