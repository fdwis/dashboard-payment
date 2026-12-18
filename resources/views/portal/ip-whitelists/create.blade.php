@extends('layouts.app')

@section('title', 'Tambah IP Whitelist - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah Entri IP Whitelist</h1>
            <p class="text-muted mb-0">Masukkan CIDR kanonis, misalnya 10.0.0.0/24.</p>
        </div>
        <a href="{{ route('portal.ip-whitelists.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="create-form" method="POST" action="{{ route('portal.ip-whitelists.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="cidr" class="form-label">CIDR</label>
                    <input id="cidr" name="cidr" type="text" value="{{ old('cidr') }}" required maxlength="64"
                           class="form-control @error('cidr') is-invalid @enderror" placeholder="10.0.0.0/24">
                    <x-form-error name="cidr" />
                </div>
                <div class="mb-4">
                    <label for="label" class="form-label">Label</label>
                    <input id="label" name="label" type="text" value="{{ old('label') }}" maxlength="255"
                           class="form-control @error('label') is-invalid @enderror">
                    <x-form-error name="label" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses...">Simpan Entri</button>
            </form>
        </div>
    </div>
@endsection
