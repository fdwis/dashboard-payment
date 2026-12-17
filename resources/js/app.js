import './bootstrap';
import { initAlerts } from './modules/alerts';
import { initConfirmDialogs } from './modules/confirm';
import { initCopySecrets } from './modules/copy-secret';
import { initSubmitGuards } from './modules/submit-guard';

function initApp() {
    initConfirmDialogs();
    initSubmitGuards();
    initCopySecrets();
    initAlerts();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp);
} else {
    initApp();
}
