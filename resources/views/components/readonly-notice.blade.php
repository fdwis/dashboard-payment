@props(['title' => 'Mode baca saja'])

<div {{ $attributes->merge(['class' => 'alert alert-info mb-3']) }} role="status" aria-live="polite">
    <strong class="d-block mb-1">{{ $title }}</strong>
    {{ $slot->isEmpty() ? 'Anda dapat melihat data pada halaman ini, tetapi tidak memiliki kewenangan untuk mengubah konfigurasi.' : $slot }}
</div>
