@extends('layouts.app')

@section('title', 'Detail Transaksi - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $typeLabels = [
            'inquiry' => 'Inquiry',
            'payment' => 'Payment',
            'reversal' => 'Reversal',
        ];
        $type = data_get($transactionData, 'type');
        $typeLabel = $typeLabels[$type] ?? \App\Support\UiValue::text($type, 'Tidak tersedia');
        $status = data_get($transactionData, 'status');
        $subtitle = collect([
            data_get($transactionData, 'bill_code') ? 'Kode Tagihan: '.data_get($transactionData, 'bill_code') : null,
            $type ? 'Tipe: '.$typeLabel : null,
        ])->filter()->implode(' · ');
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Transaksi</h1>
            <p class="text-muted mb-0">{{ $subtitle !== '' ? $subtitle : 'Detail transaksi' }}</p>
        </div>
        <a href="{{ route('admin.transactions.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Ringkasan</h2>
            <dl class="row mb-0">
                <dt class="col-sm-3">Kode Tagihan</dt><dd class="col-sm-9"><x-ui-value :value="data_get($transactionData, 'bill_code')" /></dd>
                <dt class="col-sm-3">Tipe</dt><dd class="col-sm-9"><x-ui-value :value="$typeLabel" /></dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><x-ui-value :value="$status" type="badge" /></dd>
                <dt class="col-sm-3">Nominal</dt><dd class="col-sm-9"><x-ui-value :value="data_get($transactionData, 'amount')" type="currency" /></dd>
                <dt class="col-sm-3">Referensi Bank</dt><dd class="col-sm-9"><x-ui-value :value="data_get($transactionData, 'bank_reference')" /></dd>
                <dt class="col-sm-3">Waktu</dt><dd class="col-sm-9"><x-ui-value :value="data_get($transactionData, 'created_at')" type="datetime" /></dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Request Payload</h2>
            @if ($requestPayloadText !== null)
                <pre class="mb-0 small text-wrap text-break">{{ $requestPayloadText }}</pre>
            @else
                <p class="text-muted mb-0">Tidak ada data</p>
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Response Payload</h2>
            @if ($responsePayloadText !== null)
                <pre class="mb-0 small text-wrap text-break">{{ $responsePayloadText }}</pre>
            @else
                <p class="text-muted mb-0">Tidak ada data</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-3">Informasi Teknis</h2>
            <x-detail-list
                :data="['transaction_id' => $transactionId, 'client_id' => data_get($transactionData, 'client_id')]"
                :labels="['transaction_id' => 'ID Transaksi', 'client_id' => 'Client ID']"
            />
        </div>
    </div>
@endsection
