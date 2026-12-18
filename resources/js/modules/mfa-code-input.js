export function initMfaCodeInput() {
    const group = document.querySelector('[data-otp-group]');

    if (!(group instanceof HTMLElement)) {
        return;
    }

    const fallback = group.querySelector('[data-otp-fallback]');
    const boxes = group.querySelector('[data-otp-boxes]');
    const inputs = [...group.querySelectorAll('[data-otp-box]')];

    if (!(fallback instanceof HTMLInputElement) || !(boxes instanceof HTMLElement) || inputs.length === 0) {
        return;
    }

    fallback.classList.add('d-none');
    boxes.hidden = false;

    const syncValue = () => {
        fallback.value = inputs.map((input) => input.value).join('');
    };

    const focusInput = (index) => {
        const target = inputs[Math.max(0, Math.min(index, inputs.length - 1))];
        target?.focus();
        target?.select();
    };

    const distribute = (value, startIndex = 0) => {
        const digits = value.replace(/\D/g, '').slice(0, inputs.length).split('');

        if (digits.length === 0) {
            return;
        }

        digits.forEach((digit, offset) => {
            const input = inputs[startIndex + offset];

            if (input) {
                input.value = digit;
            }
        });

        syncValue();
        focusInput(Math.min(startIndex + digits.length, inputs.length - 1));
    };

    inputs.forEach((input, index) => {
        input.addEventListener('input', () => {
            const digits = input.value.replace(/\D/g, '');

            if (digits.length > 1) {
                distribute(digits, index);

                return;
            }

            input.value = digits;
            syncValue();

            if (digits !== '') {
                focusInput(index + 1);
            }
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Backspace' && input.value === '') {
                event.preventDefault();
                focusInput(index - 1);
                inputs[Math.max(0, index - 1)].value = '';
                syncValue();

                return;
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                focusInput(index - 1);
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                focusInput(index + 1);
            }
        });

        input.addEventListener('paste', (event) => {
            const pasted = event.clipboardData?.getData('text') ?? '';

            if (pasted === '') {
                return;
            }

            event.preventDefault();
            distribute(pasted, index);
        });
    });

    group.closest('form')?.addEventListener('submit', syncValue);
    syncValue();
    focusInput(0);
}
