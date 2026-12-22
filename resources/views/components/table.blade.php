@props(['caption' => null, 'tableLabel' => null, 'compact' => false, 'tableClass' => null])

<div {{ $attributes->merge(['class' => 'table-responsive']) }}>
    <table @class(['table table-hover align-middle mb-0', $tableClass, 'table-sm' => $compact]) @if ($tableLabel) aria-label="{{ $tableLabel }}" @endif>
        @if ($caption)
            <caption>{{ $caption }}</caption>
        @endif

        @isset($head)
            <thead>{{ $head }}</thead>
        @endisset

        <tbody>{{ $body ?? $slot }}</tbody>
    </table>
</div>
