@extends('layouts.auth')

@section('title', 'Reset Password — '.config('app.name'))

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Reset Password</h1>
            <p class="text-muted mb-4">Masukkan email dan password baru Anda.</p>

            <form method="POST" action="{{ route('password.update') }}" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email) }}"
                        autocomplete="username"
                        required
                        class="form-control @error('email') is-invalid @enderror"
                        @error('email') aria-describedby="email-error" @enderror
                    >
                    <x-form-error name="email" />
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password Baru</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="{{ (int) config('dashboard.password.min_length', 8) }}"
                        maxlength="{{ (int) config('dashboard.password.max_length', 255) }}"
                        class="form-control @error('password') is-invalid @enderror"
                        @error('password') aria-describedby="password-error" @enderror
                    >
                    <x-form-error name="password" />
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="form-control"
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100" data-loading-label="Menyimpan…">
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
@endsection
