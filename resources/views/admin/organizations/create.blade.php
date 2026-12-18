@extends('layouts.app')

@section('title', 'Tambah Organisasi — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah Organisasi</h1>
            <p class="text-muted mb-0">Gateway akan membuat organisasi, OAuth client, referral parent, dan kode referal secara atomik.</p>
        </div>
        <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="create-form" method="POST" action="{{ route('admin.organizations.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">Nama Organisasi</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255"
                           class="form-control @error('name') is-invalid @enderror"
                           @error('name') aria-describedby="name-error" @enderror>
                    <x-form-error name="name" />
                </div>

                <div class="mb-4">
                    <label for="code_referal" class="form-label">Kode Referal</label>
                    <input id="code_referal" name="code_referal" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           value="{{ old('code_referal') }}" required
                           class="form-control @error('code_referal') is-invalid @enderror"
                           @error('code_referal') aria-describedby="code_referal-error" @enderror>
                    <p class="form-text">Enam digit angka unik; terkunci setelah organisasi memiliki tagihan/transaksi.</p>
                    <x-form-error name="code_referal" />
                </div>

                <button type="submit" class="btn btn-primary" data-loading-label="Memproses…">Buat Organisasi</button>
            </form>
        </div>
    </div>
@endsection
