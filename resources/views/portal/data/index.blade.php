@extends('layouts.app')

@section('title', $title.' - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $title }}</h1>
        <p class="text-muted mb-0">Data read-only tenant-scoped. Field sensitif diredaksi sebelum ditampilkan.</p>
    </div>

    <x-readonly-notice>Data pada halaman ini hanya dapat dibaca dan tidak memiliki aksi perubahan.</x-readonly-notice>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('portal.'.$resource.'.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <input id="status" name="status" type="text" value="{{ $filters['status'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="from" class="form-label">Dari Tanggal</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="to" class="form-label">Sampai Tanggal</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-1">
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
                        @foreach ($columns as $label)
                            <th scope="col">{{ $label }}</th>
                        @endforeach
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        @foreach (array_keys($columns) as $key)
                            @php $value = data_get($item, $key); @endphp
                            <td>
                                @if (is_scalar($value) || $value === null)
                                    {{ $value === null || $value === '' ? '-' : $value }}
                                @else
                                    {{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}">
                            <x-empty-state title="Belum ada data" description="Tidak ada data untuk filter yang dipilih." />
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
