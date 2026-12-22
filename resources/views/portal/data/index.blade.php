@extends('layouts.app')

@section('title', $title.' - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">{{ $title }}</h1>
            <p class="text-muted mb-0">{{ $description ?? 'Data read-only tenant-scoped. Field sensitif diredaksi sebelum ditampilkan.' }}</p>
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
        :preserve-per-page="$filters['per_page'] ?? null"
    />

    <div class="card">
        <x-table-toolbar
            :title="'Daftar '.$title"
            :action="route('portal.'.$resource.'.index')"
            :filters="$filters"
            :options="$perPageOptions ?? []"
            :value="$perPage ?? $paginator->perPage()"
        />
        <div class="card-body p-0">
            <x-table :table-label="'Daftar '.$title" :compact="$resource === 'logs'" :table-class="$resource === 'logs' ? 'table-log-bank' : null">
                <x-slot:head>
                    <tr>
                        @foreach ($columns as $key => $column)
                            <th scope="col" @class([
                                'col-'.$key => true,
                                'text-end' => ($column['align'] ?? null) === 'end',
                                'd-none d-md-table-cell' => $column['mobile_hidden'] ?? false,
                            ])>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php $rowLoop = $loop; @endphp
                    <tr>
                        @foreach ($columns as $key => $column)
                            @php $value = data_get($item, $key); @endphp
                            <td @class([
                                'col-'.$key => true,
                                'text-end' => ($column['align'] ?? null) === 'end',
                                'd-none d-md-table-cell' => $column['mobile_hidden'] ?? false,
                            ])>
                                @if (($column['type'] ?? 'text') === 'row_number')
                                    <x-row-number :paginator="$paginator" :loop="$rowLoop" />
                                @elseif (($column['type'] ?? 'text') === 'transaction_action')
                                    <a href="{{ route($column['route'], data_get($item, $column['route_param'] ?? 'id')) }}" class="btn btn-sm btn-outline-primary text-nowrap" aria-label="Lihat detail payload {{ $title }} {{ data_get($item, 'id') }}">
                                        <span class="d-none d-lg-inline">Detail Payload</span>
                                        <span class="d-lg-none">Detail</span>
                                    </a>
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
