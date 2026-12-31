@php
    $active = fn (string $pattern): string => request()->routeIs($pattern) ? ' active' : '';
@endphp

<ul class="pc-navbar">
    @canCapability(\App\Support\RoleMatrix::PORTAL_DASHBOARD_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.dashboard') }}" href="{{ route('portal.dashboard') }}"@if (request()->routeIs('portal.dashboard')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-home" aria-hidden="true"></i></span>
                <span class="pc-mtext">Ringkasan</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_ORGANIZATION_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.organization') }}" href="{{ route('portal.organization') }}"@if (request()->routeIs('portal.organization')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-building" aria-hidden="true"></i></span>
                <span class="pc-mtext">Organisasi</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_OAUTH_CLIENT_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.oauth-client.*') }}" href="{{ route('portal.oauth-client.show') }}"@if (request()->routeIs('portal.oauth-client.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-key" aria-hidden="true"></i></span>
                <span class="pc-mtext">OAuth Client</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.referral-notify-configs.*') }}" href="{{ route('portal.referral-notify-configs.index') }}"@if (request()->routeIs('portal.referral-notify-configs.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-link" aria-hidden="true"></i></span>
                <span class="pc-mtext">Referral & Webhook</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.referral-clients.webhook-keys.*') }}{{ $active('portal.webhook-keys.*') }}" href="{{ route('portal.referral-notify-configs.index') }}"@if (request()->routeIs('portal.referral-clients.webhook-keys.*') || request()->routeIs('portal.webhook-keys.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-lock" aria-hidden="true"></i></span>
                <span class="pc-mtext">Signing Key</span>
            </a>
        </li>
    @endcanCapability

    @if (\App\Support\SandboxEnvironmentGate::active())
        @canCapability(\App\Support\RoleMatrix::PORTAL_SANDBOX_WEBHOOK_TEST)
            <li class="pc-item">
                <a class="pc-link{{ $active('portal.sandbox.webhook-test.*') }}" href="{{ route('portal.sandbox.webhook-test.index') }}"@if (request()->routeIs('portal.sandbox.webhook-test.*')) aria-current="page" @endif>
                    <span class="pc-micon"><i class="ti ti-test-pipe" aria-hidden="true"></i></span>
                    <span class="pc-mtext">Webhook Test</span>
                </a>
            </li>
        @endcanCapability
    @endif

    @canCapability(\App\Support\RoleMatrix::PORTAL_IP_WHITELIST_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.ip-whitelists.*') }}" href="{{ route('portal.ip-whitelists.index') }}"@if (request()->routeIs('portal.ip-whitelists.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-shield-lock" aria-hidden="true"></i></span>
                <span class="pc-mtext">IP Whitelist</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.notify-logs.*') }}" href="{{ route('portal.notify-logs.index') }}"@if (request()->routeIs('portal.notify-logs.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-bell" aria-hidden="true"></i></span>
                <span class="pc-mtext">Notify Logs</span>
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_DATA_VIEW)
        <li class="pc-item pc-caption"><label>Data Transaksi</label></li>
        @foreach (['tagihans' => ['Tagihan', 'ti-file-invoice'], 'pembayarans' => ['Pembayaran', 'ti-credit-card'], 'transactions' => ['Transaksi', 'ti-refresh'], 'logs' => ['Log Bank', 'ti-building-bank']] as $resource => [$label, $icon])
            <li class="pc-item">
                <a class="pc-link ps-4{{ $active('portal.'.$resource.'.*') }}" href="{{ route('portal.'.$resource.'.index') }}"@if (request()->routeIs('portal.'.$resource.'.*')) aria-current="page" @endif>
                    <span class="pc-micon"><i class="ti {{ $icon }}" aria-hidden="true"></i></span>
                    <span class="pc-mtext">{{ $label }}</span>
                </a>
            </li>
        @endforeach
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_AUDIT_LOGS_VIEW)
        <li class="pc-item">
            <a class="pc-link{{ $active('portal.audit-logs.*') }}" href="{{ route('portal.audit-logs.index') }}"@if (request()->routeIs('portal.audit-logs.*')) aria-current="page" @endif>
                <span class="pc-micon"><i class="ti ti-history" aria-hidden="true"></i></span>
                <span class="pc-mtext">Audit Logs</span>
            </a>
        </li>
    @endcanCapability

    <li class="pc-item">
        <a class="pc-link{{ $active('account.security') }}" href="{{ route('account.security') }}"@if (request()->routeIs('account.security')) aria-current="page" @endif>
            <span class="pc-micon"><i class="ti ti-shield-check" aria-hidden="true"></i></span>
            <span class="pc-mtext">Keamanan Akun</span>
        </a>
    </li>
</ul>
