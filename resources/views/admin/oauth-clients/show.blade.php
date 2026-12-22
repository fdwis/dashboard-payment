@extends('layouts.app')

@section('title', 'Detail OAuth Client - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $status = \App\Support\UiValue::oauthStatus($clientData);
        $isRevoked = in_array($status, ['revoked', 'inactive'], true);
        $clientIdentifier = data_get($clientData, 'id', data_get($clientData, 'client_id', $clientId));
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail OAuth Client</h1>
            <p class="text-muted mb-0">{{ data_get($clientData, 'name', 'Metadata OAuth client') }}</p>
        </div>
        <a href="{{ route('admin.oauth-clients.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Client ID</dt><dd class="col-sm-9"><x-ui-value :value="$clientIdentifier" /></dd>
                <dt class="col-sm-3">Nama</dt><dd class="col-sm-9"><x-ui-value :value="data_get($clientData, 'name')" /></dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><x-ui-value :value="$status" type="badge" /></dd>
                <dt class="col-sm-3">Grant Type</dt><dd class="col-sm-9"><x-ui-value :value="\App\Support\UiValue::grantTypes($clientData)" /></dd>
                <dt class="col-sm-3">Dibuat</dt><dd class="col-sm-9"><x-ui-value :value="data_get($clientData, 'created_at')" type="datetime" /></dd>
                <dt class="col-sm-3">Diperbarui</dt><dd class="col-sm-9"><x-ui-value :value="data_get($clientData, 'updated_at')" type="datetime" /></dd>
            </dl>
        </div>
    </div>

    @if (! $isRevoked)
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Ubah Nama Client</h2>
                <form method="POST" action="{{ route('admin.oauth-clients.update', $clientId) }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Client</label>
                        <input id="name" name="name" type="text" value="{{ old('name', data_get($clientData, 'name')) }}" required maxlength="255"
                               class="form-control @error('name') is-invalid @enderror"
                               @error('name') aria-describedby="name-error" @enderror>
                        <x-form-error name="name" />
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading-label="Menyimpan...">Simpan</button>
                </form>
            </div>
        </div>

        <div class="card border-danger">
            <div class="card-body">
                <h2 class="h5 text-danger mb-2">Regenerasi Secret & Revoke</h2>
                <p class="text-muted mb-3">Regenerasi secret akan menampilkan secret baru satu kali dan membuat secret lama tidak berlaku.</p>
                <form method="POST" action="{{ route('admin.oauth-clients.regenerate-secret', $clientId) }}" class="d-inline"
                      data-confirm="Secret lama akan langsung tidak berlaku dan secret baru hanya ditampilkan sekali."
                      data-confirm-title="Regenerasi secret?"
                      data-confirm-confirm-label="Regenerasi"
                      data-confirm-variant="warning">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning">Regenerasi Secret</button>
                </form>
                <form method="POST" action="{{ route('admin.oauth-clients.destroy', $clientId) }}" class="d-inline"
                      data-confirm="Client yang dicabut tidak dapat diedit atau diregenerasi."
                      data-confirm-title="Revoke OAuth client?"
                      data-confirm-confirm-label="Revoke"
                      data-confirm-variant="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Revoke Client</button>
                </form>
            </div>
        </div>
    @else
        <x-alert variant="warning" :dismissible="false">
            OAuth client berstatus {{ \App\Support\UiValue::statusLabel($status) }} sehingga tidak dapat diedit, diregenerasi, atau di-revoke ulang.
        </x-alert>
    @endif

    <x-confirm-assets />
@endsection
