const THEME_KEY = 'theme';
const CONTRAST_KEY = 'theme_contrast';
const DEFAULT_THEME = 'light';

function storageGet(key) {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

function storageSet(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // Storage can be unavailable in private browsing or restricted contexts.
    }
}

function mediaQuery() {
    return typeof window.matchMedia === 'function'
        ? window.matchMedia('(prefers-color-scheme: dark)')
        : null;
}

function resolvedTheme(mode) {
    if (mode !== 'default') {
        return mode === 'dark' ? 'dark' : 'light';
    }

    return mediaQuery()?.matches ? 'dark' : 'light';
}

function updateLogo(appliedTheme) {
    document.querySelectorAll('[data-logo]').forEach((image) => {
        if (!(image instanceof HTMLImageElement)) {
            return;
        }

        const source = appliedTheme === 'dark' ? image.dataset.logoDark : image.dataset.logoLight;

        if (source) {
            image.src = source;
        }
    });
}

function applyTheme(mode, { persist = false } = {}) {
    const normalized = ['light', 'dark', 'default'].includes(mode) ? mode : DEFAULT_THEME;
    const applied = resolvedTheme(normalized);

    document.body.setAttribute('data-pc-theme', applied);
    updateLogo(applied);

    document.querySelectorAll('[data-theme-mode]').forEach((button) => {
        const active = button.getAttribute('data-theme-mode') === normalized;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    if (persist) {
        storageSet(THEME_KEY, normalized);
    }

    return normalized;
}

function applyContrast(value, { persist = false } = {}) {
    const normalized = value === true || value === 'true';
    const stringValue = normalized ? 'true' : 'false';

    document.body.setAttribute('data-pc-theme_contrast', stringValue);

    document.querySelectorAll('[data-theme-contrast]').forEach((button) => {
        const active = button.getAttribute('data-theme-contrast') === stringValue;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    if (persist) {
        storageSet(CONTRAST_KEY, stringValue);
    }
}

export function initThemeSettings() {
    let currentMode = ['light', 'dark', 'default'].includes(storageGet(THEME_KEY))
        ? storageGet(THEME_KEY)
        : DEFAULT_THEME;

    const storedContrast = storageGet(CONTRAST_KEY);
    applyTheme(currentMode);
    applyContrast(storedContrast === null ? false : storedContrast);

    const systemTheme = mediaQuery();

    const syncAutoTheme = (event) => {
        if (currentMode !== 'default') {
            return;
        }

        const applied = event.matches ? 'dark' : 'light';
        document.body.setAttribute('data-pc-theme', applied);
        updateLogo(applied);
    };

    if (systemTheme) {
        if (typeof systemTheme.addEventListener === 'function') {
            systemTheme.addEventListener('change', syncAutoTheme);
        } else if (typeof systemTheme.addListener === 'function') {
            systemTheme.addListener(syncAutoTheme);
        }
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const themeButton = event.target.closest('[data-theme-mode]');

        if (themeButton) {
            event.preventDefault();
            currentMode = applyTheme(themeButton.getAttribute('data-theme-mode'), { persist: true });

            return;
        }

        const contrastButton = event.target.closest('[data-theme-contrast]');

        if (contrastButton) {
            event.preventDefault();
            applyContrast(contrastButton.getAttribute('data-theme-contrast'), { persist: true });
        }
    });
}
