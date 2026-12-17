@extends('layouts.auth')

@section('title', 'Verifikasi Email — '.config('app.name'))

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Verifikasi Email</h1>
            <p class="text-muted mb-3">
                Kami telah mengirim link verifikasi ke <strong>{{ $user->email }}</strong>.
                Buka link tersebut untuk mengaktifkan akses penuh ke Dashboard.
            </p>

            @if (! empty($rateLimitMessage))
                <x-alert variant="error">{{ $rateLimitMessage }}</x-alert>
            @endif

            @if ($errors->has('email'))
                <x-alert variant="error">{{ $errors->first('email') }}</x-alert>
            @endif

            <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
                @csrf
                <button type="submit" class="btn btn-primary w-100" data-loading-label="Mengirim…">
                    Kirim Ulang Link Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary w-100">Keluar</button>
            </form>
        </div>
    </div>
@endsection
