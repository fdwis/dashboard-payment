@extends('layouts.app')

@section('title', 'Beranda | ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">
                <i class="ti ti-logout me-1" aria-hidden="true"></i>
                Keluar
            </button>
        </form>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex align-items-start gap-3">
                        <span class="avtar avtar-l bg-light-primary text-primary rounded">
                            <i class="ti ti-layout-dashboard f-24" aria-hidden="true"></i>
                        </span>
                        <div>
                            <span class="badge bg-light-primary text-primary mb-2">Fondasi aplikasi</span>
                            <h1 class="h3 mb-2">{{ config('app.name') }}</h1>
                            <p class="text-muted mb-0">
                                Kerangka Laravel Blade dan design system Able Pro sudah tersedia. Modul dashboard akan ditambahkan pada task berikutnya.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
