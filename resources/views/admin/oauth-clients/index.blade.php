@extends('layouts.app')

@section('title', 'OAuth Client - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">OAuth Client</h1>
            <p class="text-muted mb-0">OAuth client first-party dengan grant type client_credentials.</p>
        </div>
        <a href="{{ route('admin.oauth-clients.create') }}" class="btn btn-primary">Tambah OAuth Client</a>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.oauth-clients.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="revoked" class="form-label">Status</label>
                    <select id="revoked" name="revoked" class="form-select">
                        <option value="">Semua</option>
                        <option value="0" @selected((string) ($filters['revoked'] ?? '') === '0')>Aktif</option>
                        <option value="1" @selected((string) ($filters['revoked'] ?? '') === '1')>Dicabut</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.oauth-clients.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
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
                    @php $status = \App\Support\UiValue::oauthStatus($item); @endphp
                    <tr>
                        <td><x-ui-value :value="data_get($item, 'client_id', data_get($item, 'id'))" /></td>
                        <td><x-ui-value :value="data_get($item, 'name')" /></td>
                        <td><x-ui-value :value="$status" type="badge" /></td>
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
