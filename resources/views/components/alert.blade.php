@props(['variant' => 'info', 'dismissible' => true, 'title' => null, 'autoDismiss' => null])

@php
    $variantMap = [
        'success' => 'success',
        'error' => 'danger',
        'danger' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
    ];
    $bootstrapVariant = $variantMap[$variant] ?? 'info';
    $isUrgent = in_array($variant, ['error', 'danger', 'warning'], true);
    $classes = "alert alert-{$bootstrapVariant} fade show mb-2";
    $classes .= $dismissible ? ' alert-dismissible' : '';
@endphp

<div
    {{ $attributes->merge(['class' => $classes]) }}
    role="{{ $isUrgent ? 'alert' : 'status' }}"
    aria-live="{{ $isUrgent ? 'assertive' : 'polite' }}"
    @if (is_int($autoDismiss) && $autoDismiss > 0) data-alert-autodismiss="{{ $autoDismiss }}" @endif
>
    @if ($title)
        <strong class="d-block mb-1">{{ $title }}</strong>
    @endif

    {{ $slot }}

    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    @endif
</div>
