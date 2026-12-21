@extends('layouts.app')

@section('title', 'Tambah Referral Notify Config - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah Referral Notify Config</h1>
            <p class="text-muted mb-0">Kombinasi referral client dan jenis pembayaran harus unik.</p>
        </div>
        <a href="{{ route('portal.referral-notify-configs.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="create-form" method="POST" action="{{ route('portal.referral-notify-configs.store') }}" novalidate>
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="oauth_client_id_display" class="form-label">OAuth Client ID</label>
                        <input id="oauth_client_id_display" type="text" value="{{ $oauthClientId ?? '' }}" readonly
                               class="form-control" aria-describedby="organization-mapping-help">
                    </div>
                    <div class="col-md-6">
                        <label for="referal_client_id_display" class="form-label">Referral Client ID</label>
                        <input id="referal_client_id_display" type="text" value="{{ $referralClientId ?? '' }}" readonly
                               class="form-control" aria-describedby="organization-mapping-help">
                    </div>
                </div>
                <p id="organization-mapping-help" class="form-text mt-0 mb-3">OAuth Client ID dan Referral Client ID diisi otomatis dari profil organisasi.</p>
                <div class="mb-3">
                    <label for="jenis_pembayaran_id" class="form-label">Jenis Pembayaran</label>
                    <select id="jenis_pembayaran_id" name="jenis_pembayaran_id" required
                            class="form-select @error('jenis_pembayaran_id') is-invalid @enderror"
                            @error('jenis_pembayaran_id') aria-describedby="jenis_pembayaran_id-error" @enderror>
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
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name') }}" required maxlength="100"
                           class="form-control @error('display_name') is-invalid @enderror">
                    <x-form-error name="display_name" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses...">Buat Config</button>
            </form>
        </div>
    </div>
@endsection
