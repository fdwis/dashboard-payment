@props([
    'action',
    'resetUrl',
    'filterCriteria' => [],
    'filterOptions' => [],
    'activeFilter' => ['field' => '', 'value' => ''],
    'filters' => [],
    'preservePerPage' => null,
])

<x-filter-card
    :action="$action"
    :reset-url="$resetUrl"
    :hidden-params="$preservePerPage ? ['per_page' => $preservePerPage] : []"
>
    @if (count($filterCriteria) > 1)
        <div class="col-12 col-md-3">
            <label for="filter-field" class="form-label">Filter Berdasarkan</label>
            <select id="filter-field" name="filter_field" class="form-select">
                @foreach ($filterCriteria as $value => $label)
                    <option value="{{ $value }}" @selected(($activeFilter['field'] ?? 'bill_code') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label for="filter-value" class="form-label">Nilai Filter</label>
            <input id="filter-value" name="filter_value" type="text" value="{{ $activeFilter['value'] ?? '' }}" class="form-control">
        </div>
    @elseif (count($filterCriteria) === 1)
        @php $field = (string) array_key_first($filterCriteria); @endphp
        <div class="col-12 col-md-4">
            <label for="filter-value" class="form-label">{{ $filterCriteria[$field] }}</label>
            <input type="hidden" name="filter_field" value="{{ $field }}">
            <input id="filter-value" name="filter_value" type="text" value="{{ $activeFilter['value'] ?? '' }}" class="form-control">
        </div>
    @endif

    @foreach ($filterOptions as $name => $options)
        @if (is_array($options) && $options !== [])
            @php
                $optionLabel = match ($name) {
                    'type' => 'Tipe',
                    'status' => 'Status',
                    'direction' => 'Arah',
                    'operation' => 'Operasi',
                    'per_page' => 'Baris per halaman',
                    default => ucfirst((string) $name),
                };
            @endphp
            <div class="col-12 col-md-3">
                <label for="filter-{{ $name }}" class="form-label">{{ $optionLabel }}</label>
                <select id="filter-{{ $name }}" name="{{ $name }}" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($options as $value => $optionLabel)
                        <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endforeach
</x-filter-card>
