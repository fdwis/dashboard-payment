function restoreForm(form) {
    form.removeAttribute('aria-busy');
    delete form.dataset.submitting;

    form.querySelectorAll('[data-submit-guard-hidden]').forEach((input) => input.remove());

    form.querySelectorAll('[data-submit-guard-original]').forEach((control) => {
        control.disabled = false;
        control.removeAttribute('aria-disabled');

        if (control instanceof HTMLButtonElement && control.dataset.originalLabel) {
            control.innerHTML = control.dataset.originalLabel;
            delete control.dataset.originalLabel;
        }

        delete control.dataset.submitGuardOriginal;
    });
}

export function initSubmitGuards() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();

            return;
        }

        const submitter = event.submitter
            ?? form.querySelector('button[type="submit"], input[type="submit"]');

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        if (!submitter) {
            return;
        }

        submitter.dataset.submitGuardOriginal = 'true';

        if (submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value ?? '';
            hidden.dataset.submitGuardHidden = 'true';
            form.appendChild(hidden);
        }

        submitter.setAttribute('aria-disabled', 'true');

        if (submitter instanceof HTMLButtonElement) {
            submitter.dataset.originalLabel = submitter.innerHTML;
            submitter.textContent = submitter.dataset.loadingLabel || 'Memproses...';
        }

        submitter.disabled = true;
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach(restoreForm);
    });
}
