@extends('layouts.app')

@section('title', 'Referral Notify Config — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE); @endphp
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Referral Notify Config</h1>
            <p class="text-muted mb-0">Konfigurasi URL webhook per referral client dan jenis pembayaran.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('admin.referral-notify-configs.create') }}" class="btn btn-primary btn-sm">Tambah Config</a>
        @endif
    </div>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca konfigurasi referral notify. Perubahan konfigurasi dan URL hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.referral-notify-configs.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama tampilan atau jenis pembayaran">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="archived" @selected(($filters['status'] ?? '') === 'archived')>Arsip</option>
                    </select>
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100">Filter</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th>ID</th><th>Referral Client</th><th>Jenis Pembayaran</th><th>Nama Tampilan</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'id', '—') }}</td>
                        <td>{{ data_get($item, 'referal_client_id', '—') }}</td>
                        <td>{{ data_get($item, 'jenis_pembayaran_id', '—') }}</td>
                        <td>{{ data_get($item, 'display_name', '—') }}</td>
                        <td><x-badge :status="data_get($item, 'status', 'unknown')">{{ data_get($item, 'status', '—') }}</x-badge></td>
                        <td class="text-end">
                            <a href="{{ route('admin.referral-notify-configs.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada config" description="Tambahkan konfigurasi referral notify." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
