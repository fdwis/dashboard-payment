@extends('layouts.auth')

@section('title', 'Lupa Password — '.config('app.name'))

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Lupa Password</h1>
            <p class="text-muted mb-4">Masukkan email akun Anda. Jika terdaftar, kami akan mengirim link reset password.</p>

            <form method="POST" action="{{ route('password.email') }}" novalidate>
                @csrf

                <div class="mb-4">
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

                <button type="submit" class="btn btn-primary w-100" data-loading-label="Mengirim…">
                    Kirim Link Reset Password
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="small">Kembali ke halaman masuk</a>
            </div>
        </div>
    </div>
@endsection
