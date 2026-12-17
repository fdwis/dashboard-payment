@extends('layouts.app')

@section('title', 'Dashboard Internal — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $matrix = app(\App\Support\RoleMatrix::class);
        $user = auth()->user();
    @endphp
    <div class="card mb-3">
        <div class="card-body">
            <h1 class="h4 mb-1">Dashboard Internal</h1>
            <p class="text-muted mb-0">
                Selamat datang, <strong>{{ $user->name }}</strong> ({{ $user->role }}).
                Gunakan menu untuk mengelola konfigurasi lintas tenant dan memantau operasional Payment Gateway.
            </p>
        </div>
    </div>

    <div class="row g-3">
        @if ($matrix->allows($user, \App\Support\RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.organizations.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Organisasi & User Eksternal</h2>
                        <p class="text-muted small mb-0">Provisioning organisasi, OAuth client, referral parent, dan user eksternal.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::ADMIN_REFERRAL_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.referral-clients.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Referral & Webhook</h2>
                        <p class="text-muted small mb-0">Mapping client-code referal, config pembayaran, URL webhook, dan signing key.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::ADMIN_NOTIFY_LOGS_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.notify-logs.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Notify Logs</h2>
                        <p class="text-muted small mb-0">Pantau pengiriman webhook dan lakukan retry sesuai kewenangan.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::ADMIN_DATA_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.tagihans.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Data Transaksi</h2>
                        <p class="text-muted small mb-0">Baca data tagihan, pembayaran, transaksi, dan log bank lintas tenant.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::ADMIN_AUDIT_LOGS_VIEW))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.audit-logs.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">Audit Logs</h2>
                        <p class="text-muted small mb-0">Lihat aktivitas domain yang tercatat di Payment Gateway.</p>
                    </div>
                </a>
            </div>
        @endif

        @if ($matrix->allows($user, \App\Support\RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.internal-users.index') }}">
                    <div class="card-body">
                        <h2 class="h6 mb-1">User Internal & Role</h2>
                        <p class="text-muted small mb-0">Kelola pemberian dan pencabutan role admin internal.</p>
                    </div>
                </a>
            </div>
        @endif
    </div>
@endsection
