export function initPerPageAutoSubmit() {
    document.querySelectorAll('[data-per-page-form]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const select = form.querySelector('[data-per-page-select]');

        if (!(select instanceof HTMLSelectElement)) {
            return;
        }

        const fallbackButton = form.querySelector('[data-per-page-submit]');

        fallbackButton?.classList.add('d-none');

        select.addEventListener('change', () => {
            if (form.dataset.submitting === 'true') {
                return;
            }

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();

                return;
            }

            form.submit();
        });
    });
}
