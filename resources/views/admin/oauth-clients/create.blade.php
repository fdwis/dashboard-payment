@extends('layouts.app')

@section('title', 'Tambah OAuth Client — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah OAuth Client</h1>
            <p class="text-muted mb-0">Secret client hanya akan ditampilkan sekali setelah dibuat.</p>
        </div>
        <a href="{{ route('admin.oauth-clients.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="create-form" method="POST" action="{{ route('admin.oauth-clients.store') }}" novalidate>
                @csrf
                <div class="mb-4">
                    <label for="name" class="form-label">Nama Client</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255"
                           class="form-control @error('name') is-invalid @enderror">
                    <x-form-error name="name" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses…">Buat OAuth Client</button>
            </form>
        </div>
    </div>
@endsection
