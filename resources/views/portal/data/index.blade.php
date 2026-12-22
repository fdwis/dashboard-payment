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

    <x-transaction-data-filter
        :action="route('portal.'.$resource.'.index')"
        :reset-url="route('portal.'.$resource.'.index')"
        :filter-criteria="$filterCriteria"
        :filter-options="$filterOptions"
        :active-filter="$activeFilter"
        :filters="$filters"
    />

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col" @class(['text-end' => ($column['align'] ?? null) === 'end'])>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php $rowLoop = $loop; @endphp
                    <tr>
                        @foreach ($columns as $key => $column)
                            @php $value = data_get($item, $key); @endphp
                            <td @class(['text-end' => ($column['align'] ?? null) === 'end'])>
                                @if (($column['type'] ?? 'text') === 'row_number')
                                    <x-row-number :paginator="$paginator" :loop="$rowLoop" />
                                @elseif (($column['type'] ?? 'text') === 'transaction_action')
                                    <a href="{{ route($column['route'], data_get($item, $column['route_param'] ?? 'id')) }}" class="btn btn-sm btn-outline-primary">Detail Payload</a>
                                @else
                                    <x-ui-value :value="$value" :type="$column['type']" :fallback="$column['fallback'] ?? 'Tidak tersedia'" />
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
