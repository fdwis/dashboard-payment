@props([
    'action',
    'resetUrl' => null,
    'resetLabel' => 'Reset',
])

<div {{ $attributes->merge(['class' => 'card mb-3']) }}>
    <div class="card-body">
        <form method="GET" action="{{ $action }}" class="row g-3 align-items-end">
            {{ $slot }}

            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Filter</button>
                @if ($resetUrl)
                    <a href="{{ $resetUrl }}" class="btn btn-outline-secondary">{{ $resetLabel }}</a>
                @endif
            </div>
        </form>
    </div>
</div>
