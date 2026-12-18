function closeMobileSidebar(sidebar, toggle) {
    sidebar.classList.remove('mob-sidebar-active');
    sidebar.querySelector('.pc-menu-overlay')?.remove();
    toggle?.setAttribute('aria-expanded', 'false');
}

export function initSidebar() {
    const sidebar = document.querySelector('.pc-sidebar');

    if (!sidebar) {
        return;
    }

    const mobileToggle = document.querySelector('#mobile-collapse');
    const collapseToggle = document.querySelector('#sidebar-hide');

    mobileToggle?.addEventListener('click', (event) => {
        event.preventDefault();

        if (sidebar.classList.contains('mob-sidebar-active')) {
            closeMobileSidebar(sidebar, mobileToggle);

            return;
        }

        sidebar.classList.add('mob-sidebar-active');
        mobileToggle.setAttribute('aria-expanded', 'true');

        const overlay = document.createElement('div');
        overlay.className = 'pc-menu-overlay';
        overlay.addEventListener('click', () => closeMobileSidebar(sidebar, mobileToggle));
        sidebar.appendChild(overlay);
    });

    collapseToggle?.addEventListener('click', (event) => {
        event.preventDefault();
        const hidden = sidebar.classList.toggle('pc-sidebar-hide');
        collapseToggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('mob-sidebar-active')) {
            closeMobileSidebar(sidebar, mobileToggle);
        }
    });
}
