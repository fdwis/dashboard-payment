@php
    $active = fn (string $pattern): string => request()->routeIs($pattern) ? ' active' : '';
@endphp

<ul class="nav nav-pills flex-column gap-1">
    @canCapability(\App\Support\RoleMatrix::PORTAL_DASHBOARD_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.dashboard') }}" href="{{ route('portal.dashboard') }}"@if (request()->routeIs('portal.dashboard')) aria-current="page" @endif>
                Ringkasan
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_ORGANIZATION_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.organization') }}" href="{{ route('portal.organization') }}"@if (request()->routeIs('portal.organization')) aria-current="page" @endif>
                Organisasi
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_OAUTH_CLIENT_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.oauth-client.*') }}" href="{{ route('portal.oauth-client.show') }}"@if (request()->routeIs('portal.oauth-client.*')) aria-current="page" @endif>
                OAuth Client
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.referral-notify-configs.*') }}" href="{{ route('portal.referral-notify-configs.index') }}"@if (request()->routeIs('portal.referral-notify-configs.*')) aria-current="page" @endif>
                Referral & Webhook
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.referral-clients.webhook-keys.*') }}{{ $active('portal.webhook-keys.*') }}" href="{{ route('portal.referral-notify-configs.index') }}"@if (request()->routeIs('portal.referral-clients.webhook-keys.*') || request()->routeIs('portal.webhook-keys.*')) aria-current="page" @endif>
                Signing Key
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_IP_WHITELIST_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.ip-whitelists.*') }}" href="{{ route('portal.ip-whitelists.index') }}"@if (request()->routeIs('portal.ip-whitelists.*')) aria-current="page" @endif>
                IP Whitelist
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_NOTIFY_LOGS_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.notify-logs.*') }}" href="{{ route('portal.notify-logs.index') }}"@if (request()->routeIs('portal.notify-logs.*')) aria-current="page" @endif>
                Notify Logs
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_DATA_VIEW)
        <li class="nav-item mt-2"><span class="text-muted small text-uppercase px-2">Data Transaksi</span></li>
        <li class="nav-item">
            <a class="nav-link ps-4{{ $active('portal.tagihans.*') }}" href="{{ route('portal.tagihans.index') }}"@if (request()->routeIs('portal.tagihans.*')) aria-current="page" @endif>
                Tagihan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link ps-4{{ $active('portal.pembayarans.*') }}" href="{{ route('portal.pembayarans.index') }}"@if (request()->routeIs('portal.pembayarans.*')) aria-current="page" @endif>
                Pembayaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link ps-4{{ $active('portal.transactions.*') }}" href="{{ route('portal.transactions.index') }}"@if (request()->routeIs('portal.transactions.*')) aria-current="page" @endif>
                Transaksi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link ps-4{{ $active('portal.logs.*') }}" href="{{ route('portal.logs.index') }}"@if (request()->routeIs('portal.logs.*')) aria-current="page" @endif>
                Log Bank
            </a>
        </li>
    @endcanCapability

    @canCapability(\App\Support\RoleMatrix::PORTAL_AUDIT_LOGS_VIEW)
        <li class="nav-item">
            <a class="nav-link{{ $active('portal.audit-logs.*') }}" href="{{ route('portal.audit-logs.index') }}"@if (request()->routeIs('portal.audit-logs.*')) aria-current="page" @endif>
                Audit Logs
            </a>
        </li>
    @endcanCapability

    <li class="nav-item mt-2">
        <a class="nav-link" href="{{ route('account.security') }}">Keamanan Akun</a>
    </li>
</ul>
