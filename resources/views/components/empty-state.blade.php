@props(['title' => 'Belum ada data', 'description' => null, 'icon' => 'ti ti-inbox'])

<div {{ $attributes->merge(['class' => 'text-center py-5 px-3']) }}>
    <div class="mb-2 text-muted" aria-hidden="true">
        <i class="{{ $icon }} fs-1"></i>
    </div>
    <h2 class="h5 mb-1">{{ $title }}</h2>
    @if ($description)
        <p class="text-muted mb-3">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
