function fallbackCopy(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    const copied = document.execCommand('copy');
    textarea.remove();

    if (!copied) {
        throw new Error('Copy failed');
    }
}

function announce(container, message) {
    const feedback = container.querySelector('[data-copy-feedback]');

    if (feedback) {
        feedback.textContent = message;
    }
}

export function initCopySecrets() {
    document.addEventListener('click', async (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('[data-copy-secret]')
            : null;

        if (!button) {
            return;
        }

        const container = button.closest('[data-secret-reveal]') ?? document;
        const valueEl = container.querySelector('[data-secret-value]');

        if (!valueEl) {
            return;
        }

        const secret = valueEl.textContent ?? '';

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(secret);
            } else {
                fallbackCopy(secret);
            }

            announce(container, 'Secret disalin ke clipboard.');
        } catch {
            announce(container, 'Gagal menyalin otomatis. Salin secret secara manual.');
        }
    });
}
