export function initMfaCountdown() {
    const button = document.querySelector('[data-mfa-resend]');
    const status = document.querySelector('[data-mfa-resend-status]');

    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    let remaining = Number(button.dataset.availableIn || 0);

    if (!Number.isFinite(remaining) || remaining <= 0) {
        return;
    }

    const readyLabel = button.dataset.readyLabel || 'Kirim ulang kode OTP';

    const tick = () => {
        if (remaining <= 0) {
            button.disabled = false;
            button.textContent = readyLabel;

            if (status) {
                status.textContent = 'Anda dapat meminta kode OTP baru sekarang.';
            }

            return;
        }

        button.disabled = true;
        button.textContent = `Kirim ulang kode (${remaining} dtk)`;
        remaining -= 1;

        window.setTimeout(tick, 1000);
    };

    tick();
}
