@extends('layouts.app')

@section('title', 'User Eksternal — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">User Eksternal</h1>
            <p class="text-muted mb-0">Organisasi: {{ $organizationName ?? 'Organisasi' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.organizations.users.create', $organizationId) }}" class="btn btn-primary btn-sm">Tambah User</a>
            <a href="{{ route('admin.organizations.show', $organizationId) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Organisasi</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.organizations.users.index', $organizationId) }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama atau email">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="organization_role" class="form-label">Role</label>
                    <select id="organization_role" name="organization_role" class="form-select">
                        <option value="">Semua</option>
                        @foreach (['owner' => 'Owner', 'admin' => 'Admin', 'member' => 'Member'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['organization_role'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terverifikasi</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'name', '—') }}</td>
                        <td>{{ data_get($item, 'email', '—') }}</td>
                        <td>{{ data_get($item, 'organization_role', '—') }}</td>
                        <td><x-badge :status="data_get($item, 'status', 'unknown')">{{ data_get($item, 'status', '—') }}</x-badge></td>
                        <td>{{ data_get($item, 'email_verified_at') ? 'Ya' : 'Belum' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.organizations.users.show', ['organization' => $organizationId, 'user' => data_get($item, 'id')]) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada user eksternal" description="Tambahkan user untuk organisasi ini." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
