@extends('layouts.app')

@section('title', 'Notify Logs - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $canRetry = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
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
                <button type="submit" class="btn btn-outline-warning">Retry Notify Gagal</button>
            </form>
        @endif
    </div>

    @unless ($canRetry)
        <x-readonly-notice>Anda hanya dapat membaca notify log. Aksi retry hanya dapat dilakukan Owner atau Admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('portal.notify-logs.index') }}" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label for="transaction_id" class="form-label">Kode Tagihan</label>
                    <input id="transaction_id" name="transaction_id" type="text" value="{{ $filters['transaction_id'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="event_id" class="form-label">Event ID</label>
                    <input id="event_id" name="event_id" type="text" value="{{ $filters['event_id'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach (['pending' => 'Menunggu', 'sent' => 'Terkirim', 'failed' => 'Gagal'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="endpoint" class="form-label">Endpoint</label>
                    <input id="endpoint" name="endpoint" type="text" value="{{ $filters['endpoint'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('portal.notify-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th scope="col">No.</th><th scope="col">Kode Tagihan</th><th scope="col">Event ID</th><th scope="col">Status</th><th scope="col">Percobaan</th><th scope="col">Waktu</th><th scope="col" class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="data_get($item, 'transaction_id', data_get($item, 'kode_tagihan'))" /></td>
                        <td><x-ui-value :value="data_get($item, 'event_id')" /></td>
                        <td><x-ui-value :value="data_get($item, 'status')" type="badge" /></td>
                        <td><x-ui-value :value="data_get($item, 'attempts', data_get($item, 'retry_count'))" fallback="0" /></td>
                        <td><x-ui-value :value="data_get($item, 'last_attempt_at', data_get($item, 'created_at'))" type="datetime" /></td>
                        <td class="text-end">
                            <a href="{{ route('portal.notify-logs.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada notify log" description="Belum ada riwayat pengiriman webhook untuk organisasi ini." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
    <x-confirm-assets />
@endsection
