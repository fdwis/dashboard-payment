@extends('layouts.app')

@section('title', 'Detail Log Bank - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $billCode = data_get($logData, 'bill_code');
        $direction = data_get($logData, 'direction');
        $directionLabel = \App\Support\UiValue::logDirectionLabel($direction);
        $directionVariant = match (strtolower((string) $direction)) {
            'request' => 'info',
            'response' => 'success',
            default => 'secondary',
        };
        $operationLabel = \App\Support\UiValue::logOperationLabel(data_get($logData, 'operation'));
        $subtitle = collect([
            $billCode ? 'Kode Tagihan: '.$billCode : null,
            'Operasi: '.$operationLabel,
            'Arah: '.$directionLabel,
        ])->filter()->implode(' · ');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Log Bank</h1>
            <p class="text-muted mb-0">{{ $subtitle }}</p>
        </div>
        <a href="{{ route('admin.logs.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Ringkasan</h2>
            <dl class="row mb-0">
                <dt class="col-sm-3">Klien/Organisasi</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($logData, 'organization_name')" /></dd>
                <dt class="col-sm-3">Kode Tagihan</dt>
                <dd class="col-sm-9"><x-ui-value :value="$billCode" /></dd>
                <dt class="col-sm-3">Arah</dt>
                <dd class="col-sm-9"><x-badge :variant="$directionVariant">{{ $directionLabel }}</x-badge></dd>
                <dt class="col-sm-3">Operasi</dt>
                <dd class="col-sm-9"><x-ui-value :value="$operationLabel" /></dd>
                <dt class="col-sm-3">Endpoint</dt>
                <dd class="col-sm-9 text-break"><x-ui-value :value="data_get($logData, 'endpoint')" fallback="Belum diatur" /></dd>
                <dt class="col-sm-3">Waktu</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($logData, 'created_at')" type="datetime" /></dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Payload</h2>
            @if ($payloadText !== null)
                <pre class="mb-0 small text-wrap text-break">{{ $payloadText }}</pre>
            @else
                <p class="text-muted mb-0">Tidak ada data</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-3">Informasi Teknis</h2>
            <x-detail-list
                :data="['log_id' => $logId, 'client_id' => data_get($logData, 'client_id')]"
                :labels="['log_id' => 'ID Log', 'client_id' => 'Client ID']"
            />
        </div>
    </div>
@endsection
