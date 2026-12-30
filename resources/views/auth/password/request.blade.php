@extends('layouts.auth')

@section('title', 'Lupa Password - '.config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-end mb-4 gap-2">
        <h3 class="mb-0"><b>Lupa Password</b></h3>
        <a href="{{ route('login') }}" class="link-primary">Kembali ke Login</a>
    </div>

    @if (! empty($sandboxEnvironment))
        <x-alert variant="info" :dismissible="false">
            Akun yang tertaut ke Portal Production harus mengubah password melalui Portal Production. Reset password lokal hanya untuk akun platform sandbox yang tidak tertaut.
        </x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                class="form-control @error('email') is-invalid @enderror"
                @error('email') aria-describedby="email-error" @enderror
            >
            <x-form-error name="email" />
        </div>

        <p class="text-sm text-muted">Jangan lupa memeriksa kotak SPAM jika email belum masuk.</p>

        <div class="d-grid mt-3">
            <button type="submit" class="btn btn-primary" data-loading-label="Mengirim...">
                Kirim Email Reset Password
            </button>
        </div>
    </form>
@endsection
