@extends('layouts.app')

@section('title', 'Organisasi — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Organisasi</h1>
            <p class="text-muted mb-0">Daftar organisasi eksternal beserta kode referal dan status.</p>
        </div>
        <a href="{{ route('admin.organizations.create') }}" class="btn btn-primary">Tambah Organisasi</a>
    </div>

    @if ($revealedSecret)
        <x-secret-reveal :label="$revealedSecret['label']" :secret="$revealedSecret['secret']" :note="$revealedSecret['note']" />
    @endif

    <div class="card">
        <x-table-toolbar
            title="Daftar Organisasi"
            :action="route('admin.organizations.index')"
            :filters="$filters"
            :options="[25, 50, 100]"
            :value="$paginator->perPage()"
        />
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Kode Referal</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </x-slot:head>

                @forelse ($paginator as $item)
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="data_get($item, 'name')" /></td>
                        <td><x-ui-value :value="data_get($item, 'code_referal')" fallback="Belum diatur" /></td>
                        <td><x-ui-value :value="data_get($item, 'status')" type="badge" /></td>
                        <td class="text-end">
                            <a href="{{ route('admin.organizations.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state title="Belum ada organisasi" description="Tambahkan organisasi eksternal untuk memulai provisioning." />
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
