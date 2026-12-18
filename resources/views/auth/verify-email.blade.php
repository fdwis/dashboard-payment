@extends('layouts.auth')

@section('title', 'Verifikasi Email - '.config('app.name'))

@section('content')
    <div class="mb-4">
        <h3 class="mb-2"><b>Verifikasi Email</b></h3>
        <p class="text-muted mb-2">
            Kami telah mengirim link verifikasi ke <strong>{{ $user->email }}</strong>.
            Buka link tersebut untuk mengaktifkan akses penuh ke Dashboard.
        </p>
    </div>

    @if (! empty($rateLimitMessage))
        <x-alert variant="error">{{ $rateLimitMessage }}</x-alert>
    @endif

    @if ($errors->has('email'))
        <x-alert variant="error">{{ $errors->first('email') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
        @csrf
        <div class="d-grid">
            <button type="submit" class="btn btn-primary" data-loading-label="Mengirim...">
                Kirim Ulang Link Verifikasi
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <div class="d-grid">
            <button type="submit" class="btn btn-outline-secondary">Keluar</button>
        </div>
    </form>
@endsection
