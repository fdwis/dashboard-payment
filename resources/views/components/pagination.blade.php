@props(['paginator'])

@php
    $paginator = $paginator->withQueryString();
    $paginator->onEachSide(1);
@endphp

@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 mt-3">
        <p class="text-muted small mb-0">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div class="d-flex d-md-none align-items-center gap-2" role="group" aria-label="Navigasi halaman ringkas">
            @if ($paginator->onFirstPage())
                <span class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true">Sebelumnya</span>
            @else
                <a class="btn btn-sm btn-outline-secondary" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">Sebelumnya</a>
            @endif

            <span class="small text-muted text-nowrap" aria-current="page">
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a class="btn btn-sm btn-outline-secondary" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">Berikutnya</a>
            @else
                <span class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true">Berikutnya</span>
            @endif
        </div>

        <ul class="pagination mb-0 d-none d-md-flex">
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                @if ($paginator->onFirstPage())
                    <span class="page-link" aria-disabled="true">Sebelumnya</span>
                @else
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">Sebelumnya</a>
                @endif
            </li>

            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                <li class="page-item {{ $link['active'] ? 'active' : '' }}" @if ($link['active']) aria-current="page" @endif>
                    @if ($link['url'])
                        <a class="page-link" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @else
                        <span class="page-link">{{ $link['label'] }}</span>
                    @endif
                </li>
            @endforeach

            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                @if ($paginator->hasMorePages())
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">Berikutnya</a>
                @else
                    <span class="page-link" aria-disabled="true">Berikutnya</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
