@props([
    'title' => '',
    'action',
    'filters' => [],
    'options' => [25, 50, 100],
    'value' => 50,
])

@if ($options !== [])
    <div {{ $attributes->merge(['class' => 'card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3']) }}>
        @if ($title !== '')
            <span class="fw-semibold small text-muted">{{ $title }}</span>
        @endif
        <x-table-per-page
            :action="$action"
            :filters="$filters"
            :options="$options"
            :value="$value"
        />
    </div>
@endif
