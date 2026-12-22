@extends('layouts.app')

@section('title', $title.' - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">{{ $title }}</h1>
            <p class="text-muted mb-0">Data read-only tenant-scoped. Field sensitif diredaksi sebelum ditampilkan.</p>
        </div>
    </div>

    <x-readonly-notice>Data pada halaman ini hanya dapat dibaca dan tidak memiliki aksi perubahan.</x-readonly-notice>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('portal.'.$resource.'.index') }}" class="row g-3 align-items-end">
                @foreach ($filterFields as $name => $label)
                    <div class="col-md-3">
                        <label for="filter-{{ $name }}" class="form-label">{{ $label }}</label>
                        <input id="filter-{{ $name }}" name="{{ $name }}" type="text" value="{{ $filters[$name] ?? '' }}" class="form-control">
                    </div>
                @endforeach
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('portal.'.$resource.'.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col">{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php $rowLoop = $loop; @endphp
                    <tr>
                        @foreach ($columns as $key => $column)
                            @php $value = data_get($item, $key); @endphp
                            <td>
                                @if (($column['type'] ?? 'text') === 'row_number')
                                    <x-row-number :paginator="$paginator" :loop="$rowLoop" />
                                @else
                                    <x-ui-value :value="$value" :type="$column['type']" />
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
