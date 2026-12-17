@extends('layouts.app')

@section('title', 'OAuth Client — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">OAuth Client</h1>
            <p class="text-muted mb-0">OAuth client first-party dengan grant type client_credentials.</p>
        </div>
        <a href="{{ route('admin.oauth-clients.create') }}" class="btn btn-primary btn-sm">Tambah OAuth Client</a>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.oauth-clients.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama atau client ID">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="revoked" @selected(($filters['status'] ?? '') === 'revoked')>Revoked</option>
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
                    <tr><th>Client ID</th><th>Nama</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'client_id', data_get($item, 'id', '—')) }}</td>
                        <td>{{ data_get($item, 'name', '—') }}</td>
                        <td><x-badge :status="data_get($item, 'status', 'unknown')">{{ data_get($item, 'status', '—') }}</x-badge></td>
                        <td class="text-end">
                            <a href="{{ route('admin.oauth-clients.show', data_get($item, 'id', data_get($item, 'client_id'))) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty-state title="Belum ada OAuth client" description="Tambahkan OAuth client untuk memulai." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
