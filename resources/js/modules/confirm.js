export function initConfirmDialogs() {
    const dialog = document.querySelector('[data-confirm-dialog]');

    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    const titleEl = dialog.querySelector('[data-confirm-title]');
    const messageEl = dialog.querySelector('[data-confirm-message]');
    const acceptButton = dialog.querySelector('[data-confirm-accept]');
    const cancelButtons = dialog.querySelectorAll('[data-confirm-cancel]');

    const defaultTitle = titleEl?.textContent ?? 'Konfirmasi aksi';
    const defaultMessage = messageEl?.textContent ?? '';
    const defaultAcceptLabel = acceptButton?.textContent ?? 'Ya, lanjutkan';
    const defaultAcceptClass = acceptButton?.className ?? 'btn btn-danger';

    let pendingForm = null;
    let pendingSubmitter = null;
    let triggerElement = null;

    const closeDialog = () => {
        if (dialog.open) {
            dialog.close();
        }
    };

    const resetDialog = () => {
        pendingForm = null;
        pendingSubmitter = null;

        if (titleEl) {
            titleEl.textContent = defaultTitle;
        }

        if (messageEl) {
            messageEl.textContent = defaultMessage;
        }

        if (acceptButton) {
            acceptButton.textContent = defaultAcceptLabel;
            acceptButton.className = defaultAcceptClass;
        }
    };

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

        pendingForm = form;
        pendingSubmitter = event.submitter ?? null;
        triggerElement = event.submitter ?? document.activeElement;

        if (titleEl) {
            titleEl.textContent = form.dataset.confirmTitle || defaultTitle;
        }

        if (messageEl) {
            messageEl.textContent = form.dataset.confirmMessage || form.getAttribute('data-confirm') || defaultMessage;
        }

        if (acceptButton) {
            acceptButton.textContent = form.dataset.confirmButton || defaultAcceptLabel;

            if (form.dataset.confirmVariant) {
                acceptButton.className = `btn btn-${form.dataset.confirmVariant}`;
            } else {
                acceptButton.className = defaultAcceptClass;
            }
        }

        dialog.showModal();
        (cancelButtons[0] ?? acceptButton)?.focus();
    });

    acceptButton?.addEventListener('click', () => {
        if (!pendingForm) {
            closeDialog();

            return;
        }

        const form = pendingForm;
        const submitter = pendingSubmitter;

        pendingForm = null;
        pendingSubmitter = null;
        form.dataset.confirmed = 'true';
        dialog.close();

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit(submitter ?? undefined);
        } else {
            form.submit();
        }
    });

    cancelButtons.forEach((button) => {
        button.addEventListener('click', closeDialog);
    });

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeDialog();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    dialog.addEventListener('close', () => {
        resetDialog();

        if (triggerElement instanceof HTMLElement) {
            triggerElement.focus();
        }

        triggerElement = null;
    });
}
