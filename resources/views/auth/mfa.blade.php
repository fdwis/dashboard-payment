@extends('layouts.auth')

@section('title', 'Verifikasi OTP — '.config('app.name'))

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Verifikasi OTP</h1>
            <p class="text-muted mb-3">
                Masukkan kode 6 digit yang dikirim ke <strong>{{ $user->email }}</strong>.
                Kode berlaku selama {{ (int) config('dashboard.mfa.otp_ttl_minutes', 5) }} menit.
            </p>

            @if (! empty($rateLimitMessage))
                <x-alert variant="error" :dismissible="false">{{ $rateLimitMessage }}</x-alert>
            @endif

            <form method="POST" action="{{ route('mfa.verify') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="code" class="form-label">Kode OTP</label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        autocomplete="one-time-code"
                        required
                        value=""
                        class="form-control form-control-lg text-center @error('code') is-invalid @enderror"
                        @error('code') aria-describedby="code-error" @enderror
                    >
                    <x-form-error name="code" />
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3" data-loading-label="Memverifikasi…">
                    Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('mfa.resend') }}" class="mb-3">
                @csrf
                <button
                    type="submit"
                    class="btn btn-outline-secondary w-100"
                    data-mfa-resend
                    data-available-in="{{ $resendAvailableIn }}"
                    data-ready-label="Kirim ulang kode OTP"
                    @if ($resendAvailableIn > 0) disabled @endif
                >
                    @if ($resendAvailableIn > 0)
                        Kirim ulang kode ({{ $resendAvailableIn }} dtk)
                    @else
                        Kirim ulang kode OTP
                    @endif
                </button>
                <p class="small text-muted text-center mb-0 mt-2" role="status" aria-live="polite" data-mfa-resend-status>
                    @if ($resendAvailableIn > 0)
                        Anda dapat meminta kode baru setelah hitungan selesai.
                    @endif
                </p>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary w-100">Keluar</button>
            </form>
        </div>
    </div>
@endsection
