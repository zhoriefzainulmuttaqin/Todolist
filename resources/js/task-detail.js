const linkSelector = 'a[data-task-detail]';
const interactiveSelector = 'a, button, input, select, textarea, label, summary, form, [contenteditable]';

export function initializeTaskDetail() {
    const dialog = document.getElementById('task-detail-dialog');
    if (!dialog?.showModal) return;

    const content = dialog.querySelector('[data-task-detail-content]');
    const loading = dialog.querySelector('[data-task-detail-loading]');
    const error = dialog.querySelector('[data-task-detail-error]');
    let trigger;
    let request;

    dialog.addEventListener('close', () => {
        if (dialog.open) return;

        request?.abort();
        content.replaceChildren();

        const focusTarget = trigger?.isConnected
            ? trigger
            : [...document.querySelectorAll(linkSelector)].find((link) => link.href === trigger?.href);
        (focusTarget ?? document.getElementById('content'))?.focus({ preventScroll: true });
    });

    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;

        const { left, right, top, bottom } = dialog.getBoundingClientRect();
        if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) {
            dialog.close();
        }
    });

    document.addEventListener('click', async (event) => {
        if (dialog.open || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (!(event.target instanceof Element)) return;

        let link = event.target.closest(linkSelector);
        if (!link && !event.target.closest(interactiveSelector) && window.getSelection()?.isCollapsed !== false) {
            link = event.target.closest('[data-task-card]')?.querySelector(linkSelector);
        }
        if (!link) return;

        event.preventDefault();
        trigger = link;
        request?.abort();
        request = new AbortController();
        const { signal } = request;

        content.replaceChildren(loading.content.cloneNode(true));
        dialog.showModal();
        dialog.scrollTop = 0;

        try {
            const response = await fetch(link.href, { headers: { 'X-Task-Detail': '1' }, signal });
            if (!response.ok || response.redirected) throw new Error('Task detail unavailable');

            const template = document.createElement('template');
            template.innerHTML = await response.text();
            const panel = template.content.firstElementChild;
            if (!panel?.matches('[data-task-detail-panel]')) throw new Error('Task detail missing');
            if (!signal.aborted && dialog.open) content.replaceChildren(panel);
        } catch {
            if (signal.aborted || !dialog.open) return;

            const fallback = error.content.cloneNode(true);
            fallback.querySelector('a').href = link.href;
            content.replaceChildren(fallback);
        }
    });
}
