@props([
    'title' => 'Konfirmasi aksi',
    'confirmLabel' => 'Ya, lanjutkan',
    'cancelLabel' => 'Batal',
])

<dialog
    class="confirm-dialog"
    data-confirm-dialog
    aria-modal="true"
    aria-labelledby="confirm-dialog-title"
    aria-describedby="confirm-dialog-message"
>
    <div class="modal-content border-0">
        <div class="modal-header">
            <h2 class="modal-title fs-5" id="confirm-dialog-title" data-confirm-title>{{ $title }}</h2>
            <button type="button" class="btn-close" data-confirm-cancel aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
            <p class="mb-0" id="confirm-dialog-message" data-confirm-message>{{ $slot }}</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-confirm-cancel>{{ $cancelLabel }}</button>
            <button type="button" class="btn btn-danger" data-confirm-accept>{{ $confirmLabel }}</button>
        </div>
    </div>
</dialog>
