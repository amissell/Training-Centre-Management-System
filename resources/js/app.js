const sidebar = document.querySelector('[data-sidebar]');
const backdrop = document.querySelector('[data-sidebar-backdrop]');
const toggle = document.querySelector('[data-sidebar-toggle]');
const closeButton = document.querySelector('[data-sidebar-close]');

if (sidebar && backdrop && toggle && closeButton) {
    const desktop = window.matchMedia('(min-width: 1024px)');
    let mobileOpen = false;

    const setOpen = (open, restoreFocus = false) => {
        mobileOpen = !desktop.matches && open;
        const visible = desktop.matches || mobileOpen;

        sidebar.classList.toggle('-translate-x-full', !visible);
        sidebar.inert = !visible;
        sidebar.setAttribute('aria-hidden', String(!visible));
        backdrop.classList.toggle('hidden', !mobileOpen);
        toggle.setAttribute('aria-expanded', String(mobileOpen));
        document.body.classList.toggle('overflow-hidden', mobileOpen);

        if (mobileOpen) {
            closeButton.focus();
        } else if (restoreFocus && !desktop.matches) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(!mobileOpen);
    });
    closeButton.addEventListener('click', () => setOpen(false, true));
    backdrop.addEventListener('click', () => setOpen(false, true));
    document.addEventListener('keydown', (event) => {
        if (!mobileOpen) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false, true);
            return;
        }

        if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    desktop.addEventListener('change', () => {
        const focusWasInsideSidebar = sidebar.contains(document.activeElement);
        setOpen(false);

        if (focusWasInsideSidebar) {
            if (desktop.matches) {
                sidebar.querySelector('a[href]')?.focus();
            } else {
                toggle.focus();
            }
        }
    });
    setOpen(false);
}
