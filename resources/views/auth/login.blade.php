@extends('layouts.auth')

@section('title', 'Masuk - '.config('app.name'))

@section('content')
    <h4 class="text-center f-w-500 mb-3">Masuk dengan email Anda</h4>

    @if (! empty($rateLimitMessage))
        <x-alert variant="error" :dismissible="false">{{ $rateLimitMessage }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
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

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                class="form-control @error('password') is-invalid @enderror"
                @error('password') aria-describedby="password-error" @enderror
            >
            <x-form-error name="password" />
        </div>

        <div class="d-flex justify-content-end mb-4">
            <a href="{{ route('password.request') }}" class="link-primary small">Lupa Password?</a>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary" data-loading-label="Memproses...">
                Masuk
            </button>
        </div>
    </form>
@endsection
