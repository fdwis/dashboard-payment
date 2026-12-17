@extends('layouts.auth')

@section('title', 'Masuk — '.config('app.name'))

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Masuk</h1>
            <p class="text-muted mb-4">Gunakan email dan password akun Dashboard Payment Anda.</p>

            @if (! empty($rateLimitMessage))
                <x-alert variant="error">{{ $rateLimitMessage }}</x-alert>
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

                <div class="mb-4">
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

                <button type="submit" class="btn btn-primary w-100" data-loading-label="Memproses…">
                    Masuk
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="{{ route('password.request') }}" class="small">Lupa password?</a>
            </div>
        </div>
    </div>
@endsection
