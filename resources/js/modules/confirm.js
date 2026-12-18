function confirmConfigFrom(element) {
    const variant = ['danger', 'warning', 'primary'].includes(element.dataset.confirmVariant)
        ? element.dataset.confirmVariant
        : 'danger';

    return {
        title: element.dataset.confirmTitle || 'Konfirmasi aksi',
        message: element.dataset.confirmMessage || element.dataset.confirm || '',
        confirmLabel: element.dataset.confirmConfirmLabel || element.dataset.confirmButton || 'Ya, lanjutkan',
        cancelLabel: element.dataset.confirmCancelLabel || 'Batal',
        variant,
    };
}

function formIsDirty(sourceId) {
    const form = sourceId ? document.getElementById(sourceId) : null;

    return form instanceof HTMLFormElement && form.dataset.dirty === 'true';
}

function requestConfirmation(config) {
    const reduceMotion = typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (window.Swal && typeof window.Swal.fire === 'function') {
        return window.Swal.fire({
            title: config.title,
            text: config.message,
            icon: config.variant === 'primary' ? 'question' : 'warning',
            showCancelButton: true,
            confirmButtonText: config.confirmLabel,
            cancelButtonText: config.cancelLabel,
            buttonsStyling: false,
            reverseButtons: true,
            focusCancel: config.variant !== 'primary',
            returnFocus: true,
            animation: ! reduceMotion,
            customClass: {
                confirmButton: `btn btn-${config.variant}`,
                cancelButton: 'btn btn-outline-secondary',
            },
        }).then((result) => Boolean(result.isConfirmed));
    }

    const text = [config.title, config.message].filter(Boolean).join('\n');

    return Promise.resolve(window.confirm(text));
}

export function initConfirmDialogs() {
    const markDirty = (event) => {
        const form = event.target instanceof Element ? event.target.closest('form') : null;

        if (form instanceof HTMLFormElement) {
            form.dataset.dirty = 'true';
        }
    };

    document.addEventListener('input', markDirty);
    document.addEventListener('change', markDirty);

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;

            return;
        }

        if (!form.hasAttribute('data-confirm')) {
            return;
        }

        event.preventDefault();
        const submitter = event.submitter ?? null;
        const trigger = event.submitter ?? document.activeElement;

        requestConfirmation(confirmConfigFrom(form)).then((confirmed) => {
            if (!confirmed) {
                if (trigger instanceof HTMLElement) {
                    trigger.focus();
                }

                return;
            }

            form.dataset.confirmed = 'true';

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter ?? undefined);
            } else {
                form.submit();
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || event.defaultPrevented) {
            return;
        }

        const link = event.target.closest('a[data-confirm], a[data-unsaved-confirm]');

        if (!(link instanceof HTMLAnchorElement) || link.target === '_blank') {
            return;
        }

        if (link.hasAttribute('data-unsaved-confirm') && ! formIsDirty(link.dataset.unsavedSource)) {
            return;
        }

        const config = link.hasAttribute('data-unsaved-confirm')
            ? {
                title: link.dataset.unsavedTitle || 'Tinggalkan halaman?',
                message: link.dataset.unsavedMessage || 'Perubahan yang belum disimpan akan hilang.',
                confirmLabel: link.dataset.unsavedConfirmLabel || 'Tinggalkan halaman',
                cancelLabel: link.dataset.unsavedCancelLabel || 'Tetap di halaman',
                variant: 'warning',
            }
            : confirmConfigFrom(link);

        event.preventDefault();
        requestConfirmation(config).then((confirmed) => {
            if (confirmed) {
                window.location.assign(link.href);
            }
        });
    });
}
