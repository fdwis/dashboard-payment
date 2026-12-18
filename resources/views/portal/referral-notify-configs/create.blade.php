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
                <div class="mb-3">
                    <label for="referal_client_id" class="form-label">Referral Client ID</label>
                    <input id="referal_client_id" name="referal_client_id" type="number" min="1" value="{{ old('referal_client_id') }}" required
                           class="form-control @error('referal_client_id') is-invalid @enderror">
                    <x-form-error name="referal_client_id" />
                </div>
                <div class="mb-3">
                    <label for="jenis_pembayaran_id" class="form-label">Jenis Pembayaran ID</label>
                    <input id="jenis_pembayaran_id" name="jenis_pembayaran_id" type="number" min="1" value="{{ old('jenis_pembayaran_id') }}" required
                           class="form-control @error('jenis_pembayaran_id') is-invalid @enderror">
                    <x-form-error name="jenis_pembayaran_id" />
                </div>
                <div class="mb-4">
                    <label for="display_name" class="form-label">Nama Tampilan</label>
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name') }}" required maxlength="255"
                           class="form-control @error('display_name') is-invalid @enderror">
                    <x-form-error name="display_name" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses...">Buat Config</button>
            </form>
        </div>
    </div>
@endsection
