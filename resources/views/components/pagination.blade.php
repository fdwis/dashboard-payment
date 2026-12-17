@props(['paginator'])

@php
    $paginator = $paginator->withQueryString();
@endphp

@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 mt-3">
        <p class="text-muted small mb-0">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <ul class="pagination mb-0">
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
