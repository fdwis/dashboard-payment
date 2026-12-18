@props([
    'data' => [],
    'labels' => [],
    'types' => [],
    'fallback' => 'Tidak tersedia',
])

@php
    $rows = [];
    foreach ($labels as $key => $label) {
        if (is_array($data) && array_key_exists($key, $data)) {
            $rows[$key] = ['label' => $label, 'value' => $data[$key]];
        }
    }
@endphp

@if ($rows === [])
    <p class="text-muted mb-0">{{ $fallback }}</p>
@else
    <dl class="row mb-0">
        @foreach ($rows as $key => $row)
            @php $type = $types[$key] ?? 'text'; @endphp
            <dt class="col-sm-3">{{ $row['label'] }}</dt>
            <dd class="col-sm-9">
                @if (is_array($row['value']))
                    <pre class="mb-0 small text-wrap">{{ json_encode($row['value'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @elseif ($type === 'badge')
                    <x-ui-value :value="$row['value']" type="badge" />
                @else
                    <x-ui-value :value="$row['value']" :type="$type" :fallback="$fallback" />
                @endif
            </dd>
        @endforeach
    </dl>
@endif
