@extends('layouts.app')

@section('title', 'Audit Logs - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">Audit Logs</h1>
        <p class="text-muted mb-0">Audit log tenant read-only. Metadata rahasia tidak ditampilkan.</p>
    </div>

    <x-readonly-notice>Audit log hanya dapat dibaca dan tidak memiliki aksi perubahan.</x-readonly-notice>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('portal.audit-logs.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="action" class="form-label">Action / Event</label>
                    <input id="action" name="action" type="text" value="{{ $filters['action'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="event" class="form-label">Event</label>
                    <input id="event" name="event" type="text" value="{{ $filters['event'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-1">
                    <label for="from" class="form-label">Dari</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-1">
                    <label for="to" class="form-label">Sampai</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th>ID</th><th>Waktu</th><th>Event / Action</th><th>Actor</th><th>Organisasi</th><th>Request ID</th><th class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'id', '-') }}</td>
                        <td>{{ data_get($item, 'created_at', data_get($item, 'timestamp', '-')) }}</td>
                        <td>{{ data_get($item, 'event', data_get($item, 'action', '-')) }}</td>
                        <td>{{ data_get($item, 'actor_user_id', data_get($item, 'user_id', '-')) }}</td>
                        <td>{{ data_get($item, 'organization_id', '-') }}</td>
                        <td>{{ data_get($item, 'request_id', '-') }}</td>
                        <td class="text-end">
                            <a href="{{ route('portal.audit-logs.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada audit log" description="Belum ada aktivitas audit yang tercatat." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
