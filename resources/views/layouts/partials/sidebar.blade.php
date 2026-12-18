@php
    $currentUser = auth()->user();
    $userInitials = $currentUser
        ? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($currentUser->name ?: $currentUser->email, 0, 1))
        : '';
    $userRole = $currentUser
        ? ($currentUser->isExternal() ? $currentUser->organization_role : $currentUser->role)
        : null;
@endphp

<nav class="pc-sidebar" aria-label="Navigasi utama">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="{{ url('/') }}" class="b-brand text-primary d-inline-flex align-items-center gap-2">
                <img src="{{ asset('assets/images/logo/logo_umj.png') }}" width="40" height="41" class="img-fluid b-brand-logo" alt="{{ config('app.name') }}" data-logo data-logo-light="{{ asset('assets/images/logo/logo_umj.png') }}" data-logo-dark="{{ asset('assets/images/logo/logo_umj.png') }}">
                <span class="b-brand-name fw-semibold">{{ config('app.name') }}</span>
            </a>
        </div>

        <div class="navbar-content">
            @if ($currentUser)
                <div class="card pc-user-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <span class="avtar avtar-s bg-light-primary text-primary fw-semibold" aria-hidden="true">{{ $userInitials }}</span>
                            </div>
                            <div class="flex-grow-1 ms-3 me-2">
                                <h6 class="mb-0">{{ $currentUser->name }}</h6>
                                <small class="text-muted">{{ $userRole ?: 'Pengguna' }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @hasSection('navigation')
                @yield('navigation')
            @elseif ($currentUser)
                @if ($currentUser->isExternal())
                    @include('portal.partials.navigation')
                @else
                    @include('admin.partials.navigation')
                @endif
            @endif
        </div>
    </div>
</nav>
