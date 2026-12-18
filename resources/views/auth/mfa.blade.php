@extends('layouts.auth')

@section('title', 'Verifikasi OTP - '.config('app.name'))

@section('content')
    <div class="mb-4">
        <h3 class="mb-2"><b>Masukkan Kode Verifikasi</b></h3>
        <p class="text-muted mb-2">
            Masukkan kode 6 digit yang dikirim ke <strong>{{ $user->email }}</strong>.
            Kode berlaku selama {{ (int) config('dashboard.mfa.otp_ttl_minutes', 5) }} menit.
        </p>
    </div>

    @if (! empty($rateLimitMessage))
        <x-alert variant="error" :dismissible="false">{{ $rateLimitMessage }}</x-alert>
    @endif

    <form method="POST" action="{{ route('mfa.verify') }}" novalidate>
        @csrf

        <div class="mb-3" data-otp-group>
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
                data-otp-fallback
                class="form-control form-control-lg text-center @error('code') is-invalid @enderror"
                @error('code') aria-describedby="code-error" @enderror
            >
            <div class="d-flex justify-content-between gap-2" data-otp-boxes role="group" aria-label="Kode OTP 6 digit" hidden>
                @for ($i = 1; $i <= 6; $i++)
                    <input
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="1"
                        autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                        data-otp-box
                        aria-label="Digit OTP {{ $i }}"
                        @error('code') aria-describedby="code-error" @enderror
                        class="form-control form-control-lg text-center code-input @error('code') is-invalid @enderror"
                    >
                @endfor
            </div>
            <x-form-error name="code" />
        </div>

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-primary" data-loading-label="Memverifikasi...">
                Verifikasi
            </button>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-3 gap-2 flex-wrap">
        <p class="mb-0">Tidak menerima email?</p>
        <form method="POST" action="{{ route('mfa.resend') }}" class="m-0">
            @csrf
            <button
                type="submit"
                class="btn btn-link p-0 align-baseline link-primary"
                data-mfa-resend
                data-available-in="{{ $resendAvailableIn }}"
                data-ready-label="Kirim ulang kode"
                @if ($resendAvailableIn > 0) disabled @endif
            >
                @if ($resendAvailableIn > 0)
                    Kirim ulang kode ({{ $resendAvailableIn }} dtk)
                @else
                    Kirim ulang kode
                @endif
            </button>
        </form>
    </div>
    <p class="small text-muted mb-3" role="status" aria-live="polite" data-mfa-resend-status>
        @if ($resendAvailableIn > 0)
            Anda dapat meminta kode baru setelah hitungan selesai.
        @endif
    </p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <div class="d-grid">
            <button type="submit" class="btn btn-outline-secondary">Keluar</button>
        </div>
    </form>
@endsection
