@extends('layouts.app')

@section('title', 'Masuk | ' . config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5 col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h1 class="h5 mb-0">Masuk ke dashboard</h1>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">Gunakan akun staf yang terdaftar.</p>

                    <form method="POST" action="{{ route('login.store') }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ is_string(old('email')) ? old('email') : '' }}"
                                autocomplete="username"
                                required
                                autofocus
                                aria-describedby="email-feedback"
                            >
                            @error('email')
                                <div id="email-feedback" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                autocomplete="current-password"
                                required
                                aria-describedby="password-feedback"
                            >
                            @error('password')
                                <div id="password-feedback" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
