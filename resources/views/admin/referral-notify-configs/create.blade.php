@extends('layouts.app')

@section('title', 'Tambah Referral Notify Config — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah Referral Notify Config</h1>
            <p class="text-muted mb-0">Kombinasi referral client dan jenis pembayaran harus unik.</p>
        </div>
        <a href="{{ route('admin.referral-notify-configs.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="create-form" method="POST" action="{{ route('admin.referral-notify-configs.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="referal_client_id" class="form-label">Referral Client</label>
                    <select id="referal_client_id" name="referal_client_id" required
                            class="form-select @error('referal_client_id') is-invalid @enderror">
                        <option value="">Pilih Referral Client</option>
                        @foreach ($referralClients as $referralClient)
                            <option value="{{ $referralClient['id'] }}" @selected((string) old('referal_client_id') === (string) $referralClient['id'])>
                                {{ $referralClient['client_name'] !== '' ? $referralClient['client_name'] : ($referralClient['client_id'] !== '' ? $referralClient['client_id'] : 'Client belum diatur') }} — Kode: {{ $referralClient['code_referal'] !== '' ? $referralClient['code_referal'] : 'Belum diatur' }} (#{{ $referralClient['id'] }})
                            </option>
                        @endforeach
                    </select>
                    @if ($referralClients === [])
                        <p class="form-text text-danger">Belum ada Referral Client yang tersedia.</p>
                    @endif
                    <x-form-error name="referal_client_id" />
                </div>
                <div class="mb-3">
                    <label for="jenis_pembayaran_id" class="form-label">Jenis Pembayaran</label>
                    <select id="jenis_pembayaran_id" name="jenis_pembayaran_id" required
                            class="form-select @error('jenis_pembayaran_id') is-invalid @enderror">
                        <option value="">Pilih jenis pembayaran</option>
                        @foreach ($paymentTypes as $paymentType)
                            <option value="{{ $paymentType['id'] }}" @selected((string) old('jenis_pembayaran_id') === (string) $paymentType['id'])>
                                {{ $paymentType['name'] }}
                            </option>
                        @endforeach
                    </select>
                    @if ($paymentTypes === [])
                        <p class="form-text text-danger">Data referensi jenis pembayaran belum tersedia.</p>
                    @endif
                    <x-form-error name="jenis_pembayaran_id" />
                </div>
                <div class="mb-4">
                    <label for="display_name" class="form-label">Nama Tampilan</label>
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name') }}" required maxlength="255"
                           class="form-control @error('display_name') is-invalid @enderror">
                    <x-form-error name="display_name" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses…">Buat Config</button>
            </form>
        </div>
    </div>
@endsection
