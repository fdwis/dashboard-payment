@props([
    'paginator',
    'loop',
])

{{ ($paginator->firstItem() ?? 0) + $loop->index }}
