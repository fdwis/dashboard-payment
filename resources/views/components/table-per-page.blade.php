@props([
    'action',
    'filters' => [],
    'options' => [],
    'value' => 50,
    'label' => 'Baris per halaman',
])

@if ($options !== [])
    <form method="GET" action="{{ $action }}" class="d-flex flex-wrap align-items-center gap-2 ms-md-auto" data-per-page-form>
        @foreach ($filters as $name => $filterValue)
            @if (! in_array($name, ['per_page', 'page'], true) && is_scalar($filterValue) && trim((string) $filterValue) !== '')
                <input type="hidden" name="{{ $name }}" value="{{ $filterValue }}">
            @endif
        @endforeach

        <label for="per-page" class="small text-muted text-nowrap mb-0">{{ $label }}</label>
        <select id="per-page" name="per_page" class="form-select w-auto" data-per-page-select>
            @foreach ($options as $option)
                <option value="{{ $option }}" @selected((int) $value === (int) $option)>{{ $option }} baris</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-outline-secondary" data-per-page-submit>{{ $label === 'Baris per halaman' ? 'Terapkan' : 'Apply' }}</button>
    </form>
@endif
