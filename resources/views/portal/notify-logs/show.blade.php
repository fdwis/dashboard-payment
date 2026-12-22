@extends('layouts.app')

@section('title', 'Detail Notify Log - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $canRetry = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY);
    @endphp

    @php
        $logTicket = data_get($logData, 'transaction_id', data_get($logData, 'kode_tagihan'));
        $logEvent = data_get($logData, 'event_id');
        $logSubtitle = collect([
            $logTicket ? 'Kode Tagihan: '.$logTicket : null,
            $logEvent ? 'Event: '.$logEvent : null,
        ])->filter()->implode(' · ');
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Notify Log</h1>
            <p class="text-muted mb-0">{{ $logSubtitle !== '' ? $logSubtitle : 'Detail pengiriman webhook' }}</p>
        </div>
        <a href="{{ route('portal.notify-logs.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <x-detail-list
                :data="$logData"
                :labels="[
                    'transaction_id' => 'Kode Tagihan',
                    'event_id' => 'Event ID',
                    'status' => 'Status',
                    'attempts' => 'Percobaan',
                    'endpoint' => 'Endpoint',
                    'last_attempt_at' => 'Percobaan Terakhir',
                    'last_error' => 'Error Terakhir',
                    'created_at' => 'Dibuat',
                    'updated_at' => 'Diperbarui',
                    'payload' => 'Payload',
                    'response_body' => 'Respons',
                ]"
                :types="['status' => 'badge', 'last_attempt_at' => 'datetime', 'created_at' => 'datetime', 'updated_at' => 'datetime']"
            />
        </div>
    </div>

    @if (data_get($logData, 'id') !== null)
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Informasi Teknis</h2>
                <x-detail-list :data="$logData" :labels="['id' => 'ID Log']" />
            </div>
        </div>
    @endif

    @unless ($canRetry)
        <x-readonly-notice>Anda hanya dapat membaca detail notify log. Aksi retry hanya dapat dilakukan Owner atau Admin.</x-readonly-notice>
    @endunless

    @if ($canRetry)
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-2">Retry Notify</h2>
                <p class="text-muted mb-3">Retry mengikuti aturan Payment Gateway; snapshot endpoint yang sudah usang akan ditolak.</p>
                <form method="POST" action="{{ route('portal.notify-logs.retry', $logId) }}"
                      data-confirm="Sistem akan mengirim ulang webhook untuk notify log ini sesuai aturan Payment Gateway."
                      data-confirm-title="Retry notify?"
                      data-confirm-confirm-label="Retry"
                      data-confirm-variant="warning">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning">Retry Notify</button>
                </form>
            </div>
        </div>
    @endif

    <x-confirm-assets />
@endsection
