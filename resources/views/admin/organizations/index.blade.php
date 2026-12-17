@extends('layouts.app')

@section('title', 'Organisasi — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Organisasi</h1>
            <p class="text-muted mb-0">Daftar organisasi eksternal beserta kode referal dan status.</p>
        </div>
        <a href="{{ route('admin.organizations.create') }}" class="btn btn-primary btn-sm">Tambah Organisasi</a>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.organizations.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama atau kode referal">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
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
                        <th scope="col">ID</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Kode Referal</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </x-slot:head>

                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'id', '—') }}</td>
                        <td>{{ data_get($item, 'name', '—') }}</td>
                        <td>{{ data_get($item, 'code_referal', '—') }}</td>
                        <td><x-badge :status="data_get($item, 'status', 'unknown')">{{ data_get($item, 'status', '—') }}</x-badge></td>
                        <td class="text-end">
                            <a href="{{ route('admin.organizations.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state title="Belum ada organisasi" description="Tambahkan organisasi eksternal untuk memulai provisioning." />
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
