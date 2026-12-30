@extends('layouts.auth')

@section('title', 'Reset Password - '.config('app.name'))

@section('content')
    <div class="mb-4">
        <h3 class="mb-2"><b>Reset Password</b></h3>
        <p class="text-muted mb-0">Silakan pilih password baru Anda.</p>
    </div>

    @if (! empty($linkedAccount))
        <x-alert variant="info" :dismissible="false">
            Akun ini tertaut ke Portal Production. Silakan ubah password melalui Portal Production.
        </x-alert>
        <div class="d-grid mt-3">
            <a href="{{ route('login') }}" class="btn btn-primary">Kembali ke Login</a>
        </div>
    @else
        @if (! empty($sandboxEnvironment))
            <x-alert variant="info" :dismissible="false">
                Akun yang tertaut ke Portal Production harus mengubah password melalui Portal Production. Reset password lokal hanya untuk akun platform sandbox yang tidak tertaut.
            </x-alert>
        @endif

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

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan...">
                Reset Password
            </button>
        </div>
    </form>
    @endif
@endsection
