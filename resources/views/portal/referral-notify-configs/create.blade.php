@extends('layouts.app')

@section('title', 'Tambah Referral Notify Config - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $context = $referralClientContext ?? [];
        $clientName = \App\Support\UiValue::text($context['client_name'] ?? null, '');
        $codeReferal = \App\Support\UiValue::text($context['code_referal'] ?? null, '');
        $contextSummary = collect([
            $clientName !== '' ? 'Referral Client: '.$clientName : null,
            $codeReferal !== '' ? 'Kode Referal: '.$codeReferal : null,
        ])->filter()->implode(' · ');
        $noPaymentTypes = $paymentTypes === [];
        $paymentDescribedBy = 'jenis_pembayaran_id-help'.($errors->has('jenis_pembayaran_id') ? ' jenis_pembayaran_id-error' : '');
        $displayDescribedBy = 'display_name-help'.($errors->has('display_name') ? ' display_name-error' : '');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah Referral Notify Config</h1>
            <p class="text-muted mb-0">Setiap jenis pembayaran hanya dapat memiliki satu config untuk organisasi Anda.</p>
        </div>
        <a href="{{ route('portal.referral-notify-configs.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="alert alert-light border mb-3">
                <span class="small text-muted d-block mb-1">Config akan dibuat untuk konteks organisasi berikut:</span>
                <span class="fw-semibold">{{ $contextSummary !== '' ? $contextSummary : 'Belum diatur' }}</span>
            </div>

            <form id="create-form" method="POST" action="{{ route('portal.referral-notify-configs.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="jenis_pembayaran_id" class="form-label">Jenis Pembayaran</label>
                    <select id="jenis_pembayaran_id" name="jenis_pembayaran_id" required
                            class="form-select @error('jenis_pembayaran_id') is-invalid @enderror"
                            aria-describedby="{{ $paymentDescribedBy }}"
                            @disabled($noPaymentTypes)>
                        <option value="">Pilih jenis pembayaran</option>
                        @foreach ($paymentTypes as $paymentType)
                            <option value="{{ $paymentType['id'] }}" @selected((string) old('jenis_pembayaran_id') === (string) $paymentType['id'])>
                                {{ $paymentType['name'] }}
                            </option>
                        @endforeach
                    </select>
                    <p id="jenis_pembayaran_id-help" class="form-text mt-1">Pilih jenis pembayaran yang belum memiliki config untuk organisasi ini.</p>
                    @if ($noPaymentTypes)
                        <div class="alert alert-warning mt-2 mb-0" role="alert">
                            Data referensi jenis pembayaran belum tersedia. Form tidak dapat dikirim sampai data referensi tersedia.
                        </div>
                    @endif
                    <x-form-error name="jenis_pembayaran_id" />
                </div>
                <div class="mb-4">
                    <label for="display_name" class="form-label">Nama Tampilan</label>
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name') }}" required maxlength="100"
                           placeholder="Contoh: Virtual Account BCA" autocomplete="off"
                           class="form-control @error('display_name') is-invalid @enderror"
                           aria-describedby="{{ $displayDescribedBy }}">
                    <p id="display_name-help" class="form-text mt-1">Nama yang tampil di daftar dan detail config, maksimal 100 karakter.</p>
                    <x-form-error name="display_name" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses..." @disabled($noPaymentTypes) @if ($noPaymentTypes) aria-disabled="true" @endif>Buat Config</button>
            </form>
        </div>
    </div>
@endsection
