@props(['caption' => null])

<div {{ $attributes->merge(['class' => 'table-responsive']) }}>
    <table class="table table-hover align-middle mb-0">
        @if ($caption)
            <caption>{{ $caption }}</caption>
        @endif

        @isset($head)
            <thead>{{ $head }}</thead>
        @endisset

        <tbody>{{ $body ?? $slot }}</tbody>
    </table>
</div>
