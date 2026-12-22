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

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.internal-users.index') }}" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama atau email">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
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
                        <td>{{ data_get($item, 'name', '—') }} @if ($isRoot)<x-badge status="primary">Root</x-badge>@endif</td>
                        <td>{{ data_get($item, 'email', '—') }}</td>
                        <td><x-badge :status="$targetRole ?: 'secondary'">{{ $targetRole ?: 'user' }}</x-badge></td>
                        <td><x-badge :status="data_get($item, 'status', 'unknown')">{{ data_get($item, 'status', '—') }}</x-badge></td>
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
