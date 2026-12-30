@extends('layouts.app')

@section('title', 'Sandbox Links - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">Sandbox Links</h1>
        <p class="text-muted mb-0">Mapping manual akun production ke akun Portal Sandbox. Gunakan hanya untuk menyelesaikan konflik email/penautan.</p>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Mapping Organisasi</h2>

            @if ($organizationLinks->isEmpty())
                <x-empty-state title="Belum ada mapping organisasi" description="Mapping organisasi sandbox akan tampil setelah provisioning tenant." />
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Production Organization ID</th>
                                <th scope="col">Sandbox Organization ID</th>
                                <th scope="col">Dibuat</th>
                                <th scope="col">Diperbarui</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($organizationLinks as $link)
                                <tr>
                                    <td>{{ $link->production_organization_id }}</td>
                                    <td>{{ $link->sandbox_organization_id }}</td>
                                    <td><x-ui-value :value="$link->created_at" type="datetime" fallback="Tidak tersedia" /></td>
                                    <td><x-ui-value :value="$link->updated_at" type="datetime" fallback="Tidak tersedia" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Mapping User</h2>

            @if ($userLinks->isEmpty())
                <x-empty-state title="Belum ada mapping user" description="Mapping user production ke sandbox akan tampil setelah handoff atau penautan manual." />
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Production User ID</th>
                                <th scope="col">Sandbox User ID</th>
                                <th scope="col">Production Organization ID</th>
                                <th scope="col">Nama Sandbox</th>
                                <th scope="col">Email Sandbox</th>
                                <th scope="col">Status</th>
                                <th scope="col">Organisasi Sandbox</th>
                                <th scope="col">Peran</th>
                                <th scope="col">Terakhir Sinkron</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($userLinks as $link)
                                @php($sandboxUser = $link->sandboxUser)
                                <tr>
                                    <td>{{ $link->production_user_id }}</td>
                                    <td>{{ $link->sandbox_user_id }}</td>
                                    <td>{{ $link->production_organization_id }}</td>
                                    <td><x-ui-value :value="$sandboxUser?->name" fallback="Tidak tersedia" /></td>
                                    <td><x-ui-value :value="$sandboxUser?->email" fallback="Tidak tersedia" /></td>
                                    <td><x-ui-value :value="$sandboxUser?->status" type="badge" fallback="Tidak tersedia" /></td>
                                    <td><x-ui-value :value="$sandboxUser?->organization_id" fallback="Tidak tersedia" /></td>
                                    <td><x-ui-value :value="$sandboxUser?->organization_role" fallback="Tidak tersedia" /></td>
                                    <td><x-ui-value :value="$link->last_synced_at" type="datetime" fallback="Belum pernah" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-1">Tautkan Akun Manual</h2>
            <p class="text-muted mb-3">
                Masukkan ID user production dan ID user sandbox yang akan ditautkan. ID user sandbox harus sudah berada pada organisasi sandbox yang terpetakan ke organisasi production.
            </p>

            <form method="POST" action="{{ route('admin.sandbox-links.store') }}" novalidate
                  data-confirm="Penautan manual akan menghubungkan akun production ke akun sandbox. Pastikan ID sudah benar."
                  data-confirm-title="Tautkan akun sandbox?"
                  data-confirm-confirm-label="Tautkan"
                  data-confirm-variant="primary">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="production_user_id" class="form-label">Production User ID</label>
                        <input
                            id="production_user_id"
                            name="production_user_id"
                            type="number"
                            min="1"
                            value="{{ old('production_user_id') }}"
                            required
                            class="form-control @error('production_user_id') is-invalid @enderror"
                        >
                        <x-form-error name="production_user_id" />
                    </div>

                    <div class="col-md-4">
                        <label for="sandbox_user_id" class="form-label">Sandbox User ID</label>
                        <input
                            id="sandbox_user_id"
                            name="sandbox_user_id"
                            type="number"
                            min="1"
                            value="{{ old('sandbox_user_id') }}"
                            required
                            class="form-control @error('sandbox_user_id') is-invalid @enderror"
                        >
                        <x-form-error name="sandbox_user_id" />
                    </div>

                    <div class="col-md-4">
                        <label for="production_organization_id" class="form-label">Production Organization ID (opsional)</label>
                        <input
                            id="production_organization_id"
                            name="production_organization_id"
                            type="number"
                            min="1"
                            value="{{ old('production_organization_id') }}"
                            class="form-control @error('production_organization_id') is-invalid @enderror"
                        >
                        <x-form-error name="production_organization_id" />
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary" data-loading-label="Menautkan...">
                        Tautkan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
<x-confirm-assets />
@endsection
