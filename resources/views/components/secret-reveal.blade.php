@props([
    'label' => 'Secret',
    'secret',
    'note' => 'Salin dan simpan secret ini sekarang. Nilai ini tidak akan ditampilkan lagi setelah halaman ditinggalkan.',
])

<div {{ $attributes->merge(['class' => 'alert alert-warning mb-3']) }} data-secret-reveal role="status" aria-live="polite">
    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
        <strong>{{ $label }}</strong>
        <button type="button" class="btn btn-sm btn-outline-dark" data-copy-secret aria-label="Salin {{ $label }}">
            Salin
        </button>
    </div>

    <pre class="mb-2 p-2 bg-body rounded border" spellcheck="false" autocomplete="off"><code data-secret-value>{{ $secret }}</code></pre>

    <p class="small mb-1">{{ $note }}</p>
    <p class="small mb-0" role="status" aria-live="polite" data-copy-feedback></p>
</div>
