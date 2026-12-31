@php
    $currentUser = auth()->user();
    $userInitials = $currentUser
        ? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($currentUser->name ?: $currentUser->email, 0, 1))
        : '';
    $userRole = $currentUser
        ? ($currentUser->isExternal() ? $currentUser->organization_role : $currentUser->role)
        : null;
    $showSandboxHandoff = $currentUser
        && app(\App\Support\SandboxHandoffSwitch::class)->enabledFor($currentUser);
@endphp

<header class="pc-header">
    <div class="header-wrapper">
        <div class="me-auto pc-mob-drp">
            <ul class="list-unstyled">
                <li class="pc-h-item pc-sidebar-collapse">
                    <a href="#" class="pc-head-link ms-0" id="sidebar-hide" aria-label="Lipat atau tampilkan sidebar" aria-expanded="true">
                        <i class="ti ti-menu-2" aria-hidden="true"></i>
                    </a>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <a href="#" class="pc-head-link ms-0" id="mobile-collapse" aria-label="Buka menu navigasi" aria-expanded="false">
                        <i class="ti ti-menu-2" aria-hidden="true"></i>
                    </a>
                </li>
            </ul>
        </div>

        <div class="ms-auto">
            <ul class="list-unstyled align-items-center">
                @if ($showSandboxHandoff)
                    <li class="pc-h-item">
                        <form method="POST" action="{{ route('portal.sandbox.handoff') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary" data-sandbox-handoff-button>
                                <i class="ti ti-device-laptop me-1" aria-hidden="true"></i>Buka Sandbox
                            </button>
                        </form>
                    </li>
                @endif

                @if (! empty($sandboxBanner))
                    <li class="dropdown pc-h-item">
                        <button type="button" class="badge rounded-pill bg-orange-500 text-dark border-0 px-3 py-2 d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-label="Informasi lingkungan sandbox" data-sandbox-environment-toggle>
                            <i class="ti ti-flask fs-6" aria-hidden="true"></i>
                            <span>SANDBOX</span>
                        </button>
                        <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown" data-sandbox-banner role="status" aria-live="polite">
                            <div class="dropdown-header">
                                <h5 class="m-0">Lingkungan Sandbox</h5>
                            </div>
                            <div class="dropdown-body">
                                <p class="mb-2 small">Anda berada di <strong>Portal Sandbox</strong>. Data sandbox dapat direset sewaktu-waktu.</p>

                                @if (! empty($sandboxBanner['unavailable']))
                                    <p class="mb-0 small text-muted">Informasi reset terakhir belum dapat dimuat.</p>
                                @elseif (! empty($sandboxBanner['last_reset_at']))
                                    <p class="mb-1 small text-muted">
                                        Reset terakhir:
                                        <time datetime="{{ $sandboxBanner['last_reset_at'] }}" title="{{ $sandboxBanner['last_reset_at'] }}">
                                            {{ \App\Support\UiValue::datetime($sandboxBanner['last_reset_at'], 'Belum tersedia') }}
                                        </time>
                                    </p>
                                    <p class="mb-0 small text-muted">
                                        @if (! empty($sandboxBanner['last_reset_reason']))
                                            {{ $sandboxBanner['last_reset_reason'] }}
                                        @else
                                            Belum ada alasan reset.
                                        @endif
                                    </p>
                                @else
                                    <p class="mb-0 small text-muted">Belum ada riwayat reset sandbox.</p>
                                @endif
                            </div>
                        </div>
                    </li>
                @endif

                <li class="pc-h-item">
                    <a href="#" class="pc-head-link me-0" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_pc_layout" aria-controls="offcanvas_pc_layout" aria-label="Pengaturan tampilan">
                        <i class="ti ti-settings" aria-hidden="true"></i>
                    </a>
                </li>

                @if ($currentUser)
                    <li class="dropdown pc-h-item header-user-profile">
                        <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" aria-label="Menu pengguna">
                            <span class="avtar avtar-s bg-light-primary text-primary fw-semibold" aria-hidden="true">{{ $userInitials }}</span>
                        </a>
                        <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                            <div class="dropdown-header">
                                <h5 class="m-0">Profil</h5>
                            </div>
                            <div class="dropdown-body">
                                <div class="d-flex mb-3">
                                    <div class="flex-shrink-0">
                                        <span class="avtar avtar-s bg-light-primary text-primary fw-semibold" aria-hidden="true">{{ $userInitials }}</span>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1">{{ $currentUser->name }}</h6>
                                        <span class="d-block small text-muted">{{ $currentUser->email }}</span>
                                        <span class="d-block small text-muted">{{ $userRole }}</span>
                                    </div>
                                </div>
                                <hr class="border-secondary border-opacity-50">
                                <a href="{{ route('account.security') }}" class="dropdown-item">
                                    <i class="ti ti-shield-check me-2" aria-hidden="true"></i><span>Keamanan Akun</span>
                                </a>
                                @if (Route::has('logout'))
                                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="ti ti-logout me-2" aria-hidden="true"></i>Keluar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </li>
                @endif
            </ul>
        </div>
    </div>
</header>
