<header class="navbar navbar-expand bg-white border-bottom px-0">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
            <img src="{{ asset('assets/images/logo-dark.svg') }}" alt="Dashboard Payment" height="32">
        </a>

        @auth
            <div class="d-flex align-items-center gap-3 ms-auto">
                <div class="text-end d-none d-md-block">
                    <div class="small fw-semibold">{{ auth()->user()->name }}</div>
                    <div class="text-muted small">
                        @if (auth()->user()->isExternal())
                            {{ auth()->user()->organization_role }} &middot; Organisasi #{{ auth()->user()->organization_id }}
                        @else
                            {{ auth()->user()->role }}
                        @endif
                    </div>
                </div>

                @if (Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Keluar</button>
                    </form>
                @endif
            </div>
        @endauth
    </div>
</header>
