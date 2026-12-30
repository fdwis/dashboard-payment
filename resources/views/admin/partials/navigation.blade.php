@php
    $active = fn (string $pattern): string => request()->routeIs($pattern) ? ' active' : '';
@endphp

<ul class="pc-navbar">
    <li class="pc-item">
        <a class="pc-link{{ $active('admin.dashboard') }}" href="{{ route('admin.dashboard') }}"@if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <span class="pc-micon"><i class="ti ti-home" aria-hidden="true"></i></span>
            <span class="pc-mtext">Dashboard</span>
        </a>
    </li>

    @canCapability(\App\Support\RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.organizations.*') }}" href="{{ route('admin.organizations.index') }}"@if (request()->routeIs('admin.organizations.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-building" aria-hidden="true"></i></span>
                <span class="pc-mtext">Organisasi</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_OAUTH_CLIENTS_MANAGE)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.oauth-clients.*') }}" href="{{ route('admin.oauth-clients.index') }}"@if (request()->routeIs('admin.oauth-clients.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-key" aria-hidden="true"></i></span>
                <span class="pc-mtext">OAuth Client</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_REFERRAL_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.referral-clients.*') }}" href="{{ route('admin.referral-clients.index') }}"@if (request()->routeIs('admin.referral-clients.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-share" aria-hidden="true"></i></span>
                <span class="pc-mtext">Referral Parent</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.referral-notify-configs.*') }}" href="{{ route('admin.referral-notify-configs.index') }}"@if (request()->routeIs('admin.referral-notify-configs.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-link" aria-hidden="true"></i></span>
                <span class="pc-mtext">Referral Notify Config</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_IP_WHITELIST_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.ip-whitelists.*') }}" href="{{ route('admin.ip-whitelists.index') }}"@if (request()->routeIs('admin.ip-whitelists.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-shield-lock" aria-hidden="true"></i></span>
                <span class="pc-mtext">IP Whitelist</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_NOTIFY_LOGS_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.notify-logs.*') }}" href="{{ route('admin.notify-logs.index') }}"@if (request()->routeIs('admin.notify-logs.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-bell" aria-hidden="true"></i></span>
                <span class="pc-mtext">Notify Logs</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_DATA_VIEW)
        <li class="pc-item pc-caption"><label>Data Transaksi</label></li>
        @foreach (['tagihans' => ['Tagihan', 'ti-file-invoice'], 'pembayarans' => ['Pembayaran', 'ti-credit-card'], 'transactions' => ['Transaksi', 'ti-refresh'], 'logs' => ['Log Bank', 'ti-building-bank']] as $resource => [$label, $icon])
            <li class="pc-item">
                <a class="pc-link ps-4{{ $active('admin.'.$resource.'.*') }}" href="{{ route('admin.'.$resource.'.index') }}"@if (request()->routeIs('admin.'.$resource.'.*')) aria-current="page" @endif>
                    <span class="pc-micon"><i class="ti {{ $icon }}" aria-hidden="true"></i></span>
                    <span class="pc-mtext">{{ $label }}</span>
                </a>
            </li>
        @endforeach
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_AUDIT_LOGS_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.audit-logs.*') }}" href="{{ route('admin.audit-logs.index') }}"@if (request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-history" aria-hidden="true"></i></span>
                <span class="pc-mtext">Audit Logs</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE)
        <li class="pc-item">
            <a class="pc-link{{ $active('admin.internal-users.*') }}" href="{{ route('admin.internal-users.index') }}"@if (request()->routeIs('admin.internal-users.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-users" aria-hidden="true"></i></span>
                <span class="pc-mtext">User Internal & Role</span>
            </a>
        </li>
    @endcanCapability

    @if (\App\Support\SandboxEnvironmentGate::active())
        @canCapability(\App\Support\RoleMatrix::ADMIN_SANDBOX_LINKS_MANAGE)
            <li class="pc-item">
                <a class="pc-link{{ $active('admin.sandbox-links.*') }}" href="{{ route('admin.sandbox-links.index') }}"@if (request()->routeIs('admin.sandbox-links.*')) aria-current="page" @endif>
                    <span class="pc-micon"><i class="ti ti-plug-connected" aria-hidden="true"></i></span>
                    <span class="pc-mtext">Sandbox Links</span>
                </a>
            </li>
        @endcanCapability
    @endif

    <li class="pc-item">
        <a class="pc-link{{ $active('account.security') }}" href="{{ route('account.security') }}"@if (request()->routeIs('account.security')) aria-current="page" @endif>
            <span class="pc-micon"><i class="ti ti-shield-check" aria-hidden="true"></i></span>
            <span class="pc-mtext">Keamanan Akun</span>
        </a>
    </li>
</ul>
