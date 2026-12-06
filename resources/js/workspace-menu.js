export function initializeWorkspaceMenu() {
    const dialog = document.getElementById('workspace-drawer');
    const sidebar = document.getElementById('sidebar');
    const trigger = document.querySelector('[data-open-menu]');
    const close = sidebar?.querySelector('[data-close-menu]');
    if (!dialog?.showModal || !sidebar?.showPopover || !trigger || !close) return;

    const desktop = window.matchMedia('(min-width: 64rem)');
    let navigationHadFocus = sidebar.contains(document.activeElement);
    document.addEventListener('focusin', (event) => {
        navigationHadFocus = sidebar.contains(event.target);
    });
    document.addEventListener('pointerdown', (event) => {
        if (!sidebar.contains(event.target)) navigationHadFocus = false;
    });
    trigger.removeAttribute('popovertarget');
    close.removeAttribute('popovertarget');
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', dialog.id);
    trigger.setAttribute('aria-expanded', 'false');

    trigger.addEventListener('click', () => {
        if (desktop.matches || dialog.open) return;

        dialog.append(sidebar);
        sidebar.removeAttribute('popover');
        dialog.showModal();
        trigger.setAttribute('aria-expanded', 'true');
        close.focus();
    });

    function restoreSidebar() {
        if (dialog.open || !dialog.contains(sidebar)) return;

        sidebar.setAttribute('popover', 'auto');
        dialog.after(sidebar);
        trigger.setAttribute('aria-expanded', 'false');
        const destination = desktop.matches
            ? sidebar.querySelector('[aria-current="page"]') ?? sidebar.querySelector('.ws-brand')
            : trigger;
        destination?.focus({ preventScroll: true });
    }

    function closeMenu() {
        dialog.close();
        restoreSidebar();
    }

    close.addEventListener('click', closeMenu);
    dialog.addEventListener('close', restoreSidebar);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeMenu();
    });

    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;

        const linksAndButtons = sidebar.querySelectorAll('a[href], button:not([disabled])');
        const first = linksAndButtons[0];
        const last = linksAndButtons[linksAndButtons.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;

        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right
            || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            closeMenu();
        }
    });

    desktop.addEventListener('change', ({ matches }) => {
        if (matches && dialog.open) closeMenu();
        if (!matches && navigationHadFocus
            && (sidebar.contains(document.activeElement) || document.activeElement === document.body)) {
            trigger.focus({ preventScroll: true });
        }
    });
}
