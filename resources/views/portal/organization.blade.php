@extends('layouts.app')

@section('title', 'Profil Organisasi - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $status = data_get($organizationData, 'status', 'unknown');
        $knownKeys = ['name', 'code_referal', 'status'];
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-1">Profil Organisasi</h1>
            <p class="text-muted mb-0">Data organisasi tenant Anda sesuai identitas akun.</p>
        </div>
        <a href="{{ route('portal.dashboard') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama</dt>
                <dd class="col-sm-9">{{ data_get($organizationData, 'name', '-') }}</dd>
                <dt class="col-sm-3">Kode Referal</dt>
                <dd class="col-sm-9">{{ data_get($organizationData, 'code_referal', '-') }}</dd>
                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9"><x-badge :status="$status">{{ $status }}</x-badge></dd>
            </dl>
        </div>
    </div>

    @php
        $extraFields = array_diff_key($organizationData, array_flip($knownKeys));
    @endphp

    @if ($extraFields !== [])
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3">Informasi Lainnya</h2>
                <dl class="row mb-0">
                    @foreach ($extraFields as $key => $value)
                        <dt class="col-sm-3">{{ $key }}</dt>
                        <dd class="col-sm-9">
                            @if (is_scalar($value) || $value === null)
                                {{ $value === null || $value === '' ? '-' : $value }}
                            @else
                                <pre class="mb-0 small">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </div>
    @endif
@endsection
