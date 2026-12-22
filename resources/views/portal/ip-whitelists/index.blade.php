@extends('layouts.app')

@section('title', 'IP Whitelist - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::PORTAL_IP_WHITELIST_MANAGE);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">IP Whitelist</h1>
            <p class="text-muted mb-0">Daftar entri CIDR dan label organisasi.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('portal.ip-whitelists.create') }}" class="btn btn-primary">Tambah Entri</a>
        @endif
    </div>

    <x-alert variant="warning" :dismissible="false">
        Penegakan IP whitelist belum aktif (enforcement_active: {{ $enforcementActive ? 'true' : 'false' }}).
        Entri dapat dikelola sekarang, tetapi pembatasan akses berbasis IP belum ditegakkan.
    </x-alert>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca entri IP whitelist. Perubahan entri hanya dapat dilakukan Owner atau Admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('portal.ip-whitelists.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('portal.ip-whitelists.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th scope="col">No.</th><th scope="col">CIDR</th><th scope="col">Label</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="data_get($item, 'cidr')" /></td>
                        <td><x-ui-value :value="data_get($item, 'label')" fallback="Belum diisi" /></td>
                        <td><x-ui-value :value="data_get($item, 'status')" type="badge" /></td>
                        <td class="text-end">
                            <a href="{{ route('portal.ip-whitelists.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Belum ada entri IP whitelist" description="Belum ada entri CIDR untuk organisasi ini." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
