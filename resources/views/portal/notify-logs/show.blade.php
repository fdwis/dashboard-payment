@extends('layouts.app')

@section('title', 'Detail Notify Log - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $canRetry = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY);
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Detail Notify Log</h1>
            <p class="text-muted mb-0">ID: {{ $logId }}</p>
        </div>
        <a href="{{ route('portal.notify-logs.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                @foreach ($logData as $key => $value)
                    <dt class="col-sm-3">{{ $key }}</dt>
                    <dd class="col-sm-9">
                        @if (is_scalar($value) || $value === null)
                            {{ $value === null || $value === '' ? '-' : $value }}
                        @else
                            <pre class="mb-0 small">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        @endif
                    </dd>
                @endforeach
            </dl>
        </div>
    </div>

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
