@props(['variant' => null, 'status' => null])

@php
    $statusMap = [
        'active' => 'success',
        'success' => 'success',
        'approved' => 'success',
        'verified' => 'success',
        'pending' => 'warning',
        'retiring' => 'warning',
        'unapproved' => 'warning',
        'not_configured' => 'secondary',
        'warning' => 'warning',
        'inactive' => 'secondary',
        'archived' => 'secondary',
        'draft' => 'secondary',
        'sent' => 'info',
        'expired' => 'secondary',
        'paid' => 'success',
        'unpaid' => 'warning',
        'partial' => 'info',
        'canceled' => 'danger',
        'cancelled' => 'danger',
        'reversed' => 'secondary',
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
