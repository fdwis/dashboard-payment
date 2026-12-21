@extends('layouts.app')

@section('title', 'Tambah Referral Parent — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Tambah Referral Parent</h1>
            <p class="text-muted mb-0">Satu client OAuth memiliki satu referral parent dengan kode referal 6 digit unik.</p>
        </div>
        <a href="{{ route('admin.referral-clients.index') }}" class="btn btn-outline-secondary" data-unsaved-confirm data-unsaved-source="create-form" data-unsaved-message="Perubahan yang belum disimpan akan hilang.">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="create-form" method="POST" action="{{ route('admin.referral-clients.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="client_id" class="form-label">OAuth Client</label>
                    <select id="client_id" name="client_id" required
                            class="form-select @error('client_id') is-invalid @enderror">
                        <option value="">Pilih OAuth Client</option>
                        @foreach ($oauthClients as $client)
                            <option value="{{ $client['id'] }}" @selected((string) old('client_id') === (string) $client['id'])>
                                {{ $client['name'] }} — {{ $client['id'] }}
                            </option>
                        @endforeach
                    </select>
                    @if ($oauthClients === [])
                        <p class="form-text text-danger">Belum ada OAuth Client aktif yang tersedia.</p>
                    @endif
                    <x-form-error name="client_id" />
                </div>
                <div class="mb-4">
                    <label for="code_referal" class="form-label">Kode Referal</label>
                    <input id="code_referal" name="code_referal" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           value="{{ old('code_referal') }}" required
                           class="form-control @error('code_referal') is-invalid @enderror">
                    <x-form-error name="code_referal" />
                </div>
                <button type="submit" class="btn btn-primary" data-loading-label="Memproses…">Buat Referral Parent</button>
            </form>
        </div>
    </div>
@endsection
