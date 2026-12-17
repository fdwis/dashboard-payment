@props(['variant' => null, 'status' => null])

@php
    $statusMap = [
        'active' => 'success',
        'success' => 'success',
        'approved' => 'success',
        'verified' => 'success',
        'pending' => 'warning',
        'retiring' => 'warning',
        'warning' => 'warning',
        'inactive' => 'secondary',
        'archived' => 'secondary',
        'draft' => 'secondary',
        'revoked' => 'danger',
        'failed' => 'danger',
        'danger' => 'danger',
        'info' => 'info',
        'primary' => 'primary',
    ];

    $bootstrapVariant = $variant ?? ($statusMap[$status ?? ''] ?? 'secondary');
@endphp

<span {{ $attributes->merge(['class' => "badge bg-{$bootstrapVariant}"]) }}>
    {{ $slot->isEmpty() ? $status : $slot }}
</span>
