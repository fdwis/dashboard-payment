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
@else
    {{ \App\Support\UiValue::format($value, $type, $fallback) }}
@endif
