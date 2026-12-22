@extends('layouts.app')

@section('title', 'User Internal & Role — '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">User Internal & Role</h1>
        <p class="text-muted mb-0">Hanya developer root yang dapat memberikan atau mencabut role admin internal.</p>
    </div>

    <x-filter-card :action="route('admin.internal-users.index')" :reset-url="route('admin.internal-users.index')">
        <div class="col-12 col-md-6">
            <label for="search" class="form-label">Cari</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama atau email">
        </div>
    </x-filter-card>

    <div class="card">
        <x-table-toolbar
            title="Daftar User Internal"
            :action="route('admin.internal-users.index')"
            :filters="$filters"
            :options="[15, 25, 50, 100]"
            :value="$paginator->perPage()"
        />
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php
                        $targetId = (int) data_get($item, 'id', 0);
                        $targetRole = data_get($item, 'role');
                        $isRoot = in_array($targetId, $rootIds, true);
                        $canManage = ! $isRoot && $targetRole !== \App\Models\User::ROLE_SUPER_ADMIN;
                    @endphp
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="data_get($item, 'name')" fallback="Tidak tersedia" /> @if ($isRoot)<x-badge status="primary">Root</x-badge>@endif</td>
                        <td><x-ui-value :value="data_get($item, 'email')" fallback="Tidak tersedia" /></td>
                        <td><x-badge :status="$targetRole ?: 'secondary'">{{ \App\Support\UiValue::statusLabel($targetRole ?: 'user') }}</x-badge></td>
                        <td><x-ui-value :value="data_get($item, 'status', 'unknown')" type="badge" /></td>
                        <td class="text-end">
                            @if ($canManage)
                                <form method="POST" action="{{ route('admin.users.role.update', $targetId) }}" class="d-inline"
                                      data-confirm="{{ $targetRole === 'admin' ? 'Mencabut role admin akan mengurangi kewenangan user internal.' : 'Memberikan role admin akan menambah kewenangan user internal.' }}"
                                      data-confirm-title="{{ $targetRole === 'admin' ? 'Cabut role admin?' : 'Berikan role admin?' }}"
                                      data-confirm-confirm-label="{{ $targetRole === 'admin' ? 'Cabut admin' : 'Berikan admin' }}"
                                      data-confirm-variant="{{ $targetRole === 'admin' ? 'danger' : 'primary' }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="role" value="{{ $targetRole === 'admin' ? '' : 'admin' }}">
                                    <button type="submit" class="btn btn-sm {{ $targetRole === 'admin' ? 'btn-outline-danger' : 'btn-outline-primary' }}">
                                        {{ $targetRole === 'admin' ? 'Cabut admin' : 'Berikan admin' }}
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">Dilindungi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada user internal" description="Data user internal tidak ditemukan." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
<x-confirm-assets />
@endsection
