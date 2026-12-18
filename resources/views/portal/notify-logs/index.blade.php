@extends('layouts.app')

@section('title', 'Notify Logs - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $canRetry = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY);
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Notify Logs</h1>
            <p class="text-muted mb-0">Riwayat pengiriman webhook organisasi. Payload sensitif telah diredaksi.</p>
        </div>
        @if ($canRetry)
            <form method="POST" action="{{ route('portal.notify-logs.retry-failed') }}"
                  data-confirm="Retry batch akan mencoba ulang seluruh notify yang gagal sesuai aturan Payment Gateway."
                  data-confirm-title="Retry semua notify gagal?"
                  data-confirm-confirm-label="Retry Batch"
                  data-confirm-variant="warning">
                @csrf
                <button type="submit" class="btn btn-outline-warning btn-sm">Retry Notify Gagal</button>
            </form>
        @endif
    </div>

    @unless ($canRetry)
        <x-readonly-notice>Anda hanya dapat membaca notify log. Aksi retry hanya dapat dilakukan Owner atau Admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('portal.notify-logs.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="ID atau endpoint">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach (['success' => 'Success', 'pending' => 'Pending', 'failed' => 'Failed'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="endpoint" class="form-label">Endpoint</label>
                    <input id="endpoint" name="endpoint" type="text" value="{{ $filters['endpoint'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100">Filter</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th>ID</th><th>Status</th><th>Endpoint</th><th>Percobaan</th><th>Waktu</th><th class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td>{{ data_get($item, 'id', '-') }}</td>
                        <td><x-badge :status="data_get($item, 'status', 'unknown')">{{ data_get($item, 'status', '-') }}</x-badge></td>
                        <td>{{ data_get($item, 'endpoint', '-') }}</td>
                        <td>{{ data_get($item, 'attempts', data_get($item, 'retry_count', '-')) }}</td>
                        <td>{{ data_get($item, 'created_at', data_get($item, 'last_attempt_at', '-')) }}</td>
                        <td class="text-end">
                            <a href="{{ route('portal.notify-logs.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada notify log" description="Belum ada riwayat pengiriman webhook untuk organisasi ini." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
    <x-confirm-assets />
@endsection
