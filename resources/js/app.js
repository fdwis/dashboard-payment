import './bootstrap';
import { initAlerts } from './modules/alerts';
import { initConfirmDialogs } from './modules/confirm';
import { initCopySecrets } from './modules/copy-secret';
import { initMfaCodeInput } from './modules/mfa-code-input';
import { initMfaCountdown } from './modules/mfa-countdown';
import { initPerPageAutoSubmit } from './modules/per-page';
import { initSidebar } from './modules/sidebar';
import { initSubmitGuards } from './modules/submit-guard';
import { initThemeSettings } from './modules/theme-settings';

function initApp() {
    initThemeSettings();
    initSidebar();
    initConfirmDialogs();
    initSubmitGuards();
    initCopySecrets();
    initAlerts();
    initMfaCountdown();
    initMfaCodeInput();
    initPerPageAutoSubmit();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp);
} else {
    initApp();
}
