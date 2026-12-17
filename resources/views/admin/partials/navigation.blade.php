@php
    $active = fn (string $pattern): string => request()->routeIs($pattern) ? ' active' : '';
@endphp

<ul class="nav nav-pills flex-column gap-1">
    <li class="nav-item">
        <a class="nav-link{{ $active('admin.dashboard') }}" href="{{ route('admin.dashboard') }}"@if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            Dashboard
        </a>
    </li>

    @canCapability(\App\Support\RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.organizations.*') }}" href="{{ route('admin.organizations.index') }}"@if (request()->routeIs('admin.organizations.*')) aria-current="page" @endif>
                Organisasi
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_OAUTH_CLIENTS_MANAGE)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.oauth-clients.*') }}" href="{{ route('admin.oauth-clients.index') }}"@if (request()->routeIs('admin.oauth-clients.*')) aria-current="page" @endif>
                OAuth Client
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_REFERRAL_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.referral-clients.*') }}" href="{{ route('admin.referral-clients.index') }}"@if (request()->routeIs('admin.referral-clients.*')) aria-current="page" @endif>
                Referral Parent
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.referral-notify-configs.*') }}" href="{{ route('admin.referral-notify-configs.index') }}"@if (request()->routeIs('admin.referral-notify-configs.*')) aria-current="page" @endif>
                Referral Notify Config
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_IP_WHITELIST_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.ip-whitelists.*') }}" href="{{ route('admin.ip-whitelists.index') }}"@if (request()->routeIs('admin.ip-whitelists.*')) aria-current="page" @endif>
                IP Whitelist
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_NOTIFY_LOGS_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.notify-logs.*') }}" href="{{ route('admin.notify-logs.index') }}"@if (request()->routeIs('admin.notify-logs.*')) aria-current="page" @endif>
                Notify Logs
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_DATA_VIEW)
        <li class="nav-item mt-2"><span class="text-muted small text-uppercase px-2">Data Transaksi</span></li>
        @foreach (['tagihans' => 'Tagihan', 'pembayarans' => 'Pembayaran', 'transactions' => 'Transaksi', 'logs' => 'Log Bank'] as $resource => $label)
            <li class="nav-item">
                <a class="nav-link ps-4{{ $active('admin.'.$resource.'.*') }}" href="{{ route('admin.'.$resource.'.index') }}"@if (request()->routeIs('admin.'.$resource.'.*')) aria-current="page" @endif>
                    {{ $label }}
                </a>
            </li>
        @endforeach
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_AUDIT_LOGS_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.audit-logs.*') }}" href="{{ route('admin.audit-logs.index') }}"@if (request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif>
                Audit Logs
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE)
        <li class="nav-item">
            <a class="nav-link{{ $active('admin.internal-users.*') }}" href="{{ route('admin.internal-users.index') }}"@if (request()->routeIs('admin.internal-users.*')) aria-current="page" @endif>
                User Internal & Role
            </a>
        </li>
    @endcanCapability

    <li class="nav-item mt-2">
        <a class="nav-link" href="{{ route('account.security') }}">Keamanan Akun</a>
    </li>
</ul>
