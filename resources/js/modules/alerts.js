export function initAlerts() {
    document.querySelectorAll('[data-alert-autodismiss]').forEach((alert) => {
        const delay = Number(alert.dataset.alertAutodismiss);

        if (!Number.isFinite(delay) || delay <= 0) {
            return;
        }

        let timer = null;

        const dismiss = () => {
            if (alert.isConnected) {
                alert.remove();
            }
        };

        const schedule = (ms) => {
            window.clearTimeout(timer);
            timer = window.setTimeout(dismiss, ms);
        };

        const pause = () => window.clearTimeout(timer);
        const resume = () => schedule(2000);

        schedule(delay);

        alert.addEventListener('mouseenter', pause);
        alert.addEventListener('focusin', pause);
        alert.addEventListener('mouseleave', resume);
        alert.addEventListener('focusout', resume);
    });
}
