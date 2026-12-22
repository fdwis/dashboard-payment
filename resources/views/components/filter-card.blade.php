@props([
    'action',
    'resetUrl' => null,
    'resetLabel' => 'Reset',
    'hiddenParams' => [],
])

<div {{ $attributes->merge(['class' => 'card mb-3']) }}>
    <div class="card-body">
        @php
            $preserved = $hiddenParams;
            if (request()->filled('per_page')) {
                $preserved['per_page'] = request()->query('per_page');
            }
        @endphp
        <form method="GET" action="{{ $action }}" class="row g-3 align-items-end">
            @foreach ($preserved as $name => $value)
                @if (is_scalar($value) && trim((string) $value) !== '')
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach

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
