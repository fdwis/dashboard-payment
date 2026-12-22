@props([
    'value' => null,
    'type' => 'text',
    'fallback' => 'Tidak tersedia',
])

@if ($type === 'badge')
    @php
        $status = is_scalar($value) && trim((string) $value) !== '' ? (string) $value : 'unknown';
    @endphp
    <x-badge :status="$status">{{ \App\Support\UiValue::statusLabel($status) }}</x-badge>
@elseif ($type === 'log_direction')
    @php
        $direction = is_scalar($value) ? (string) $value : '';
    @endphp
    <x-badge :variant="\App\Support\UiValue::logDirectionVariant($direction)">{{ \App\Support\UiValue::logDirectionLabel($direction) }}</x-badge>
@elseif ($type === 'log_operation')
    {{ \App\Support\UiValue::logOperationLabel($value) }}
@elseif ($type === 'endpoint')
    @php
        $endpointTitle = \App\Support\UiValue::text($value, $fallback);
    @endphp
    <span class="text-break" title="{{ $endpointTitle }}">{{ \App\Support\UiValue::endpointLabel($value, $fallback) }}</span>
@else
    {{ \App\Support\UiValue::format($value, $type, $fallback) }}
@endif
