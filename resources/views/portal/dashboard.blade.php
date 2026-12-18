@extends('layouts.app')

@section('title', 'Ringkasan Portal - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $matrix = app(\App\Support\RoleMatrix::class);
        $user = auth()->user();
        $organizationName = data_get($organizationData, 'name', 'Belum tersedia');
        $organizationStatus = data_get($organizationData, 'status', 'unknown');
        $organizationCode = data_get($organizationData, 'code_referal', data_get($organizationData, 'referral_code'));
    @endphp

    <div class="card mb-3">
        <div class="card-body">
            <h1 class="h4 mb-1">Ringkasan Portal</h1>
            <p class="text-muted mb-2">
                Selamat datang, <strong>{{ $user->name }}</strong> ({{ $user->organization_role }}).
                Anda mengakses portal untuk organisasi <strong>{{ $organizationName }}</strong>.
            </p>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-muted small">Status organisasi:</span>
                <x-badge :status="$organizationStatus">{{ $organizationStatus }}</x-badge>
                @if ($organizationCode)
                    <span class="text-muted small ms-2">Kode referal:</span>
                    <span class="fw-semibold">{{ $organizationCode }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_ORGANIZATION_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.organization') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Profil Organisasi</h2>
                        <p class="text-muted small mb-0">Lihat profil dan status organisasi Anda.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_OAUTH_CLIENT_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.oauth-client.show') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">OAuth Client</h2>
                        <p class="text-muted small mb-0">Lihat metadata OAuth client{{ $matrix->allows($user, \App\Support\RoleMatrix::PORTAL_OAUTH_CLIENT_MANAGE) ? ' dan kelola nama/secret' : '' }}.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.referral-notify-configs.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Referral & Webhook</h2>
                        <p class="text-muted small mb-0">Kelola config referral notify dan URL webhook sesuai kewenangan.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.referral-notify-configs.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Signing Key</h2>
                        <p class="text-muted small mb-0">Kelola signing key webhook melalui config referral yang dipilih.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_IP_WHITELIST_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.ip-whitelists.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">IP Whitelist</h2>
                        <p class="text-muted small mb-0">Lihat daftar entri CIDR organisasi.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.notify-logs.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Notify Logs</h2>
                        <p class="text-muted small mb-0">Pantau pengiriman webhook organisasi.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_DATA_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.tagihans.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Data Transaksi</h2>
                        <p class="text-muted small mb-0">Baca data tagihan, pembayaran, transaksi, dan log bank.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::PORTAL_AUDIT_LOGS_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('portal.audit-logs.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Audit Logs</h2>
                        <p class="text-muted small mb-0">Lihat aktivitas audit organisasi.</p>
                    </div>
                </a>
            </div>
        @endif
    </div>
@endsection
