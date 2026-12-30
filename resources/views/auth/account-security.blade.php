@extends('layouts.app')

@section('title', 'Keamanan Akun — '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Keamanan Akun</h1>
            <p class="text-muted mb-0">Kelola password dan alamat email akun Anda.</p>
        </div>
        <a href="{{ $homePath }}" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Informasi Akun</h2>
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama</dt>
                <dd class="col-sm-9">{{ $user->name }}</dd>
                <dt class="col-sm-3">Email</dt>
                <dd class="col-sm-9">{{ $user->email }}</dd>
                <dt class="col-sm-3">Role</dt>
                <dd class="col-sm-9">
                    @if ($user->isExternal())
                        {{ $user->organization_role }}@if (! empty($organizationName)) &middot; {{ $organizationName }}@endif
                    @else
                        {{ $user->role }}
                    @endif
                </dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-1">Ubah Password</h2>

            @if (! empty($sandboxLinked))
                <x-alert variant="info" :dismissible="false">
                    {{ $sandboxPasswordMessage }}
                </x-alert>
            @else
                <p class="text-muted mb-4">Setelah password diubah, sesi lain akan dikeluarkan.</p>

                <form method="POST" action="{{ route('account.password.update') }}" novalidate
                      data-confirm="Setelah password diubah, sesi lain akan dikeluarkan dari akun Anda."
                      data-confirm-title="Ubah password?"
                      data-confirm-confirm-label="Simpan Password"
                      data-confirm-variant="primary">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Password Saat Ini</label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="form-control @error('current_password') is-invalid @enderror"
                            @error('current_password') aria-describedby="current_password-error" @enderror
                        >
                        <x-form-error name="current_password" />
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

                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan…">
                        Simpan Password
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-1">Ubah Email</h2>
            <p class="text-muted mb-3">
                Email lama tetap aktif sampai Anda memverifikasi email baru.
            </p>

            @if ($pendingEmailChange)
                <x-alert variant="info" :dismissible="false">
                    Permintaan perubahan email ke <strong>{{ $pendingEmailChange->new_email }}</strong>
                    menunggu verifikasi sampai {{ $pendingEmailChange->expires_at->format('d-m-Y H:i') }}.
                </x-alert>
            @endif

            <form method="POST" action="{{ route('account.email.update') }}" novalidate
                  data-confirm="Link verifikasi akan dikirim ke email baru. Email lama tetap aktif sampai verifikasi selesai."
                  data-confirm-title="Ubah email akun?"
                  data-confirm-confirm-label="Kirim Verifikasi"
                  data-confirm-variant="primary">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="email" class="form-label">Email Baru</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        class="form-control @error('email') is-invalid @enderror"
                        @error('email') aria-describedby="email-error" @enderror
                    >
                    <x-form-error name="email" />
                </div>

                <div class="mb-4">
                    <label for="current_password_email" class="form-label">Password Saat Ini</label>
                    <input
                        id="current_password_email"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="form-control @error('current_password') is-invalid @enderror"
                        @error('current_password') aria-describedby="current_password-error" @enderror
                    >
                    <x-form-error name="current_password" />
                </div>

                <button type="submit" class="btn btn-primary" data-loading-label="Mengirim…">
                    Kirim Verifikasi Email Baru
                </button>
            </form>
        </div>
    </div>
<x-confirm-assets />
@endsection
