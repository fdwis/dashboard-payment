@extends('layouts.app')

@section('title', 'Detail Audit Log - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Detail Audit Log</h1>
            <p class="text-muted mb-0">ID: {{ $logId }}</p>
        </div>
        <a href="{{ route('portal.audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <x-readonly-notice>Audit log hanya dapat dibaca dan tidak memiliki aksi perubahan.</x-readonly-notice>

    <div class="card">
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
@endsection
