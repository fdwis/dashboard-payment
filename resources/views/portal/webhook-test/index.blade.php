@extends('layouts.app')

@section('title', 'Webhook Test - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="mb-4">
        <h1 class="h4 mb-1">Webhook Test</h1>
        <p class="text-muted mb-0">Generate dummy payload webhook sandbox dan kirim test webhook ke endpoint yang telah disetujui. Data transaksi tidak berubah.</p>
    </div>

    @if (! empty($error))
        <x-alert variant="error" :dismissible="false">{{ $error }}</x-alert>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Form Webhook Test</h2>

            <form method="POST" action="{{ route('portal.sandbox.webhook-test.submit') }}" novalidate>
                @csrf

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="bill_code" class="form-label">Kode Tagihan</label>
                        <input
                            id="bill_code"
                            name="bill_code"
                            type="text"
                            value="{{ old('bill_code', $formInput['bill_code'] ?? '') }}"
                            required
                            maxlength="255"
                            class="form-control @error('bill_code') is-invalid @enderror"
                            placeholder="Contoh: BILL-SANDBOX-0001"
                        >
                        <x-form-error name="bill_code" />
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="payment_channel" class="form-label">Payment Channel (opsional)</label>
                        <input
                            id="payment_channel"
                            name="payment_channel"
                            type="text"
                            value="{{ old('payment_channel', $formInput['payment_channel'] ?? '') }}"
                            maxlength="100"
                            class="form-control @error('payment_channel') is-invalid @enderror"
                            placeholder="Default: VA"
                        >
                        <x-form-error name="payment_channel" />
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="event_id" class="form-label">Event ID (opsional)</label>
                        <input
                            id="event_id"
                            name="event_id"
                            type="text"
                            value="{{ old('event_id', $formInput['event_id'] ?? '') }}"
                            class="form-control @error('event_id') is-invalid @enderror"
                            placeholder="Default: UUID v4 baru"
                        >
                        <x-form-error name="event_id" />
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="trx_date" class="form-label">Tanggal Transaksi (opsional)</label>
                        <input
                            id="trx_date"
                            name="trx_date"
                            type="text"
                            value="{{ old('trx_date', $formInput['trx_date'] ?? '') }}"
                            class="form-control @error('trx_date') is-invalid @enderror"
                            placeholder="Format: Y-m-d H:i:s"
                        >
                        <x-form-error name="trx_date" />
                    </div>
                </div>

                <p class="small text-muted mt-3 mb-0">
                    Opsi yang dikosongkan akan memakai default dari API Sandbox. Generate Payload tidak mengirim HTTP; Kirim Test Webhook akan memicu pengiriman sesuai konfigurasi webhook sandbox.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" name="action" value="payload" class="btn btn-outline-primary" data-loading-label="Membuat payload...">
                        Generate Payload
                    </button>
                    <button type="submit" name="action" value="send" class="btn btn-primary" data-loading-label="Mengirim...">
                        Kirim Test Webhook
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if (is_array($result) && $mode === 'payload')
        @php
            $displayPayload = is_array($result['payload'] ?? null) ? $result['payload'] : [];
            unset($displayPayload['server_key'], $displayPayload['secret'], $displayPayload['client_secret'], $displayPayload['password']);
            $payloadJson = $displayPayload === []
                ? ''
                : json_encode($displayPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        @endphp

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Hasil Generate Payload</h2>
                <dl class="row mb-3">
                    <dt class="col-sm-3" data-field="key_id">Key ID</dt>
                    <dd class="col-sm-9"><x-ui-value :value="data_get($result, 'key_id')" fallback="Tidak tersedia" /></dd>
                    <dt class="col-sm-3" data-field="effective_url">Effective URL</dt>
                    <dd class="col-sm-9"><x-ui-value :value="data_get($result, 'effective_url')" fallback="Belum tersedia" /></dd>
                    <dt class="col-sm-3" data-field="effective_url_available">Effective URL Available</dt>
                    <dd class="col-sm-9">
                        <x-ui-value :value="data_get($result, 'effective_url_available')" type="boolean" />
                    </dd>
                </dl>

                <h3 class="h6 mb-2">Payload JSON</h3>
                @if ($payloadJson !== '')
                    <pre class="bg-body-tertiary border rounded p-3 mb-0 small text-wrap">{{ $payloadJson }}</pre>
                @else
                    <x-empty-state title="Payload kosong" description="Respons API tidak mengandung payload." />
                @endif
            </div>
        </div>
    @endif

    @if (is_array($result) && $mode === 'send')
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Hasil Kirim Test Webhook</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-3" data-field="notify_log_id">Notify Log ID</dt>
                    <dd class="col-sm-9"><x-ui-value :value="data_get($result, 'notify_log_id')" fallback="Tidak tersedia" /></dd>
                    <dt class="col-sm-3" data-field="bill_code">Kode Tagihan</dt>
                    <dd class="col-sm-9"><x-ui-value :value="data_get($result, 'bill_code')" fallback="Tidak tersedia" /></dd>
                    <dt class="col-sm-3" data-field="event_id">Event ID</dt>
                    <dd class="col-sm-9"><x-ui-value :value="data_get($result, 'event_id')" fallback="Tidak tersedia" /></dd>
                    <dt class="col-sm-3" data-field="status">Status</dt>
                    <dd class="col-sm-9">
                        <span data-raw-status="{{ data_get($result, 'status') }}">
                            <x-ui-value :value="data_get($result, 'status')" type="badge" />
                        </span>
                    </dd>
                    <dt class="col-sm-3" data-field="endpoint">Endpoint</dt>
                    <dd class="col-sm-9"><x-ui-value :value="data_get($result, 'endpoint')" fallback="Belum tersedia" /></dd>
                </dl>
            </div>
        </div>
    @endif
@endsection
