@extends('layouts.app')

@section('title', 'Referral Parent - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_REFERRAL_MANAGE); @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Referral Parent</h1>
            <p class="text-muted mb-0">Mapping client OAuth ke kode referal dan konfigurasi URL webhook induk.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('admin.referral-clients.create') }}" class="btn btn-primary">Tambah Referral Parent</a>
        @endif
    </div>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca data referral parent. Perubahan konfigurasi hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    <div class="card">
        <x-table-toolbar
            title="Daftar Referral Parent"
            :action="route('admin.referral-clients.index')"
            :filters="$filters"
            :options="[25, 50, 100]"
            :value="$paginator->perPage()"
        />
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th scope="col">No.</th><th scope="col">Nama Client</th><th scope="col">Kode Referal</th><th scope="col">Status URL</th><th scope="col">Config Anak</th><th scope="col" class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php $urlStatus = data_get($item, 'url_approval_status', data_get($item, 'notify_url_status', 'unknown')); @endphp
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="\App\Support\UiValue::clientName(data_get($item, 'client_name'), data_get($item, 'client_id'))" fallback="Belum diatur" /></td>
                        <td><x-ui-value :value="data_get($item, 'code_referal')" /></td>
                        <td><x-ui-value :value="$urlStatus" type="badge" /></td>
                        <td><x-ui-value :value="data_get($item, 'notify_configs_count', data_get($item, 'children_count'))" fallback="Belum ada config" /></td>
                        <td class="text-end">
                            <a href="{{ route('admin.referral-clients.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada referral parent" description="Data referral parent belum tersedia." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
