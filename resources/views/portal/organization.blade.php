@extends('layouts.app')

@section('title', 'Profil Organisasi - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    @php
        $status = data_get($organizationData, 'status', 'unknown');
        $urlApprovalStatus = data_get($organizationData, 'url_approval_status');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Profil Organisasi</h1>
            <p class="text-muted mb-0">Data organisasi tenant Anda sesuai identitas akun.</p>
        </div>
        <a href="{{ route('portal.dashboard') }}" class="btn btn-outline-secondary">Kembali ke Ringkasan</a>
    </div>

    <div class="card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'name')" /></dd>
                <dt class="col-sm-3">Kode Referal</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'code_referal')" fallback="Belum diatur" /></dd>
                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9"><x-ui-value :value="$status" type="badge" /></dd>
                <dt class="col-sm-3">OAuth Client</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'oauth_client_id')" /></dd>
                <dt class="col-sm-3">Referral Parent</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'referal_client_id')" /></dd>
                <dt class="col-sm-3">URL Induk</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'url_notify')" fallback="Belum diatur" /></dd>
                @if ($urlApprovalStatus)
                    <dt class="col-sm-3">Status Approval URL</dt>
                    <dd class="col-sm-9"><x-ui-value :value="$urlApprovalStatus" type="badge" /></dd>
                @endif
                <dt class="col-sm-3">Peran Organisasi</dt>
                <dd class="col-sm-9"><x-ui-value :value="data_get($organizationData, 'organization_role')" /></dd>
            </dl>
        </div>
    </div>

    @php
        $knownKeys = [
            'id', 'name', 'code_referal', 'status', 'oauth_client_id', 'referal_client_id',
            'url_notify', 'url_approval_status', 'organization_role',
        ];
        $extraLabels = ['contact_email' => 'Email Kontak'];
        $extraFields = array_diff_key($organizationData, array_flip($knownKeys));
    @endphp

    @if ($extraFields !== [])
        <div class="card mt-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Informasi Lainnya</h2>
                <dl class="row mb-0">
                    @foreach ($extraFields as $key => $value)
                        <dt class="col-sm-3">{{ $extraLabels[$key] ?? \Illuminate\Support\Str::headline((string) $key) }}</dt>
                        <dd class="col-sm-9">
                            @if (is_array($value))
                                <pre class="mb-0 small text-wrap">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            @else
                                <x-ui-value :value="$value" />
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </div>
    @endif
@endsection
