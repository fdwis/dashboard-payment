@extends('layouts.app')

@section('title', 'Tambah User Eksternal — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah User Eksternal</h1>
            <p class="text-muted mb-0">Organisasi: {{ $organizationName ?? 'Organisasi' }}</p>
        </div>
        <a href="{{ route('admin.organizations.users.index', $organizationId) }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <x-alert variant="info" :dismissible="false">
                User tetap harus memverifikasi email sebelum dapat login penuh ke portal.
            </x-alert>

            <form id="create-form" method="POST" action="{{ route('admin.organizations.users.store', $organizationId) }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">Nama</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255"
                           class="form-control @error('name') is-invalid @enderror">
                    <x-form-error name="name" />
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255"
                           class="form-control @error('email') is-invalid @enderror">
                    <x-form-error name="email" />
                </div>

                <div class="mb-3">
                    <label for="organization_role" class="form-label">Role Organisasi</label>
                    <select id="organization_role" name="organization_role" required class="form-select @error('organization_role') is-invalid @enderror">
                        @foreach (['owner' => 'Owner', 'admin' => 'Admin', 'member' => 'Member'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('organization_role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-form-error name="organization_role" />
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password Awal</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password"
                           minlength="{{ (int) config('dashboard.password.min_length', 8) }}"
                           maxlength="{{ (int) config('dashboard.password.max_length', 255) }}"
                           class="form-control @error('password') is-invalid @enderror">
                    <x-form-error name="password" />
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Awal</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-control">
                </div>

                <button type="submit" class="btn btn-primary" data-loading-label="Memproses…">Buat User</button>
            </form>
        </div>
    </div>
@endsection
