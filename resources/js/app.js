import { initializeDatePicker } from './date-picker';
import { syncAgendaDisclosures } from './agenda-disclosures';
import { initializeTaskDetail } from './task-detail';
import { initializeWorkspaceMenu } from './workspace-menu';

initializeDatePicker();
initializeTaskDetail();
initializeWorkspaceMenu();

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const list = document.getElementById('app-list');
syncAgendaDisclosures(list?.querySelector('[data-task-agenda]'));

function toast(message, type = 'success') {
    const container = document.getElementById('toasts');
    if (!container) return;

    const item = document.createElement('div');
    item.className = 'toast';
    item.dataset.type = type;
    item.textContent = message;
    container.append(item);
    setTimeout(() => item.remove(), type === 'error' ? 7000 : 4500);
}

document.querySelectorAll('[data-toast]').forEach((item) => setTimeout(() => item.remove(), 4500));

function dismissCompletion(feedback) {
    const target = list?.querySelector(`[data-focus-key="task-${CSS.escape(feedback.dataset.completionFeedback)}"]`);
    feedback.remove();
    (target ?? document.getElementById('content'))?.focus({ preventScroll: true });
}

document.addEventListener('click', (event) => {
    const close = event.target.closest('[data-dismiss-completion]');
    if (!close) return;
    event.preventDefault();
    dismissCompletion(close.closest('[data-completion-feedback]'));
});

const confirmDialog = document.getElementById('confirm-dialog');

function submitConfirmed(form, submitter) {
    if (!form.isConnected) return;

    form.dataset.confirmed = 'true';
    form.requestSubmit(submitter ?? undefined);
    delete form.dataset.confirmed;
}

function askConfirmation(form, submitter) {
    if (!confirmDialog?.showModal) {
        if (confirm(form.dataset.confirm)) submitConfirmed(form, submitter);
        return;
    }

    confirmDialog.querySelector('#confirm-message').textContent = form.dataset.confirm;
    confirmDialog.querySelector('[data-confirm-accept]').textContent = form.dataset.confirmLabel ?? 'Lanjutkan';
    confirmDialog.returnValue = '';
    confirmDialog.addEventListener('close', () => {
        if (confirmDialog.returnValue === 'confirm') submitConfirmed(form, submitter);
    }, { once: true });
    confirmDialog.showModal();
}

let listRequest;

function syncTaskDateNavigation(url) {
    const navigation = document.querySelector('[data-task-date-navigation]');
    if (!navigation) return;

    const filters = new URL(url).searchParams;
    const fields = navigation.querySelectorAll('[data-task-date-filter]');
    for (const field of fields) {
        field.value = filters.get(field.name) ?? '';
        field.disabled = !field.value;
    }
    for (const link of navigation.querySelectorAll('a')) {
        const target = new URL(link.href);
        for (const field of fields) {
            if (field.disabled) target.searchParams.delete(field.name);
            else target.searchParams.set(field.name, field.value);
        }
        link.href = target.href;
    }
}

async function refreshList(url, focusKey, { background = false } = {}) {
    listRequest?.abort();
    const request = new AbortController();
    listRequest = request;
    list.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, {
            headers: { 'X-Partial': '1', 'X-Requested-With': 'XMLHttpRequest' },
            signal: request.signal,
        });
        if (!response.ok || response.redirected) return false;

        const html = await response.text();
        if (request.signal.aborted || (background && !canRefreshTaskContent())) return null;

        const template = document.createElement('template');
        template.innerHTML = html;
        const agenda = list.querySelector('[data-task-agenda]');
        const results = list.querySelector('[data-task-results]');
        const nextAgenda = template.content.querySelector('[data-task-agenda]');
        const nextResults = template.content.querySelector('[data-task-results]');
        if (!results || !nextResults || Boolean(agenda) !== Boolean(nextAgenda)) return false;

        const boardScroll = results.querySelector('[data-task-board]')?.scrollLeft;
        syncAgendaDisclosures(nextAgenda, agenda);
        agenda?.replaceWith(nextAgenda);
        results.replaceWith(nextResults);
        const board = nextResults.querySelector('[data-task-board]');
        if (board && boardScroll !== undefined) board.scrollLeft = boardScroll;

        if (focusKey) {
            const target = list.querySelector(`[data-focus-key="${CSS.escape(focusKey)}"]`);
            target?.focus({ preventScroll: true });
            if (target && board?.contains(target)) {
                target.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        }
        return true;
    } catch {
        return request.signal.aborted ? null : false;
    } finally {
        if (listRequest === request) {
            listRequest = null;
            list.removeAttribute('aria-busy');
        }
    }
}

async function navigateList(url, focusKey) {
    const refreshed = await refreshList(url, focusKey);
    if (refreshed) {
        history.replaceState(null, '', url);
        syncTaskDateNavigation(url);
        return;
    }

    if (refreshed === false && !listRequest) location.assign(url);
}

let saving = false;

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.dataset.confirm && !form.dataset.confirmed) {
        event.preventDefault();
        askConfirmation(form, event.submitter);
        return;
    }

    if (form.matches('[data-search]') && list) {
        event.preventDefault();
        const url = new URL(form.action);
        new FormData(form).forEach((value, key) => {
            if (value !== '') url.searchParams.set(key, value);
        });
        await navigateList(url.href, form.querySelector(':focus')?.dataset.focusKey ?? 'search');
        return;
    }

    if (!form.matches('[data-ajax]') || !list) return;
    event.preventDefault();
    if (saving) return;

    saving = true;
    const button = event.submitter;
    if (button) button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            body: new FormData(form),
        });

        if (response.status === 422) {
            const data = await response.json();
            const messages = Object.values(data.errors ?? {}).flat();
            toast(messages[0] ?? 'Periksa kembali isian Anda.', 'error');
            return;
        }

        if (response.status === 401 || response.status === 419 || (response.redirected && new URL(response.url).pathname === '/login')) {
            toast('Sesi berakhir. Muat ulang halaman untuk masuk kembali.', 'error');
            return;
        }

        if (!response.ok) {
            toast('Perubahan gagal disimpan. Silakan coba lagi.', 'error');
            return;
        }

        if (form.matches('[data-quick-add]')) {
            form.reset();
            form.querySelector('input[name="title"]')?.focus();
        }

        let feedback = null;
        if (form.matches('[data-completing]')) {
            const { feedback_html: html } = await response.json();
            if (html) {
                const container = document.getElementById('toasts');
                container.querySelector('[data-completion-feedback]')?.remove();
                container.insertAdjacentHTML('afterbegin', html);
                feedback = container.querySelector('[data-completion-feedback]');
                feedback.querySelector('#completion-heading').focus({ preventScroll: true });
            } else {
                toast('Tugas sudah selesai.');
            }
        } else if (form.matches('[data-completion-evidence]')) {
            feedback = form.closest('[data-completion-feedback]');
            const saved = document.createElement('p');
            saved.className = 'self-center text-sm text-muted';
            saved.textContent = 'Bukti ditambahkan.';
            form.closest('details').replaceWith(saved);
            feedback.querySelector('[data-completion-undo] button').focus({ preventScroll: true });
        } else if (form.matches('[data-completion-undo]')) {
            dismissCompletion(form.closest('[data-completion-feedback]'));
        }
        if (form.dataset.success) toast(form.dataset.success);

        if (!await refreshList(location.href, feedback ? null : button?.dataset.focusKey) && !listRequest && !feedback) {
            location.reload();
        }
    } catch {
        toast('Koneksi terputus. Periksa daftar sebelum mencoba lagi.', 'error');
    } finally {
        if (button) button.disabled = false;
        saving = false;
    }
});

document.addEventListener('change', (event) => {
    const select = event.target;
    if (!(select instanceof HTMLSelectElement) || !select.matches('[data-pic-filter]') || !select.form) return;

    select.form.querySelector('input[name="pic"]')?.remove();
    select.form.requestSubmit();
});

document.addEventListener('click', async (event) => {
    const nav = event.target.closest('[data-nav]');
    if (nav && list && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
        event.preventDefault();
        await navigateList(nav.href, nav.dataset.focusKey);
        return;
    }

    const toggle = event.target.closest('[data-toggle-password]');
    if (toggle) {
        const reveal = toggle.getAttribute('aria-pressed') !== 'true';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.dataset.togglePassword.split(' ').forEach((id) => {
            const input = document.getElementById(id);
            if (input) input.type = reveal ? 'text' : 'password';
        });
        return;
    }

    const copy = event.target.closest('[data-copy]');
    if (!copy) return;

    const source = document.getElementById(copy.dataset.copy);
    if (!source) return;

    try {
        await navigator.clipboard.writeText(source.textContent.trim());
        toast('Disalin ke clipboard');
    } catch {
        for (let parent = source.parentElement; parent; parent = parent.parentElement) {
            if (parent instanceof HTMLDetailsElement) parent.open = true;
        }
        const range = document.createRange();
        range.selectNodeContents(source);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(range);
        toast('Salin teks yang dipilih.');
    }
});

let lastSignature;
let lastAiCount;
let checking = false;

function canRefreshTaskContent() {
    return !saving && !confirmDialog?.open
        && !list.querySelector('[data-task-agenda]:focus-within, [data-task-results]:focus-within');
}

async function syncSignature() {
    if (!list?.dataset.signatureUrl || checking || listRequest || document.hidden || !canRefreshTaskContent()) return;

    checking = true;
    try {
        const response = await fetch(list.dataset.signatureUrl, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const { sig, ai } = await response.json();

        if (lastSignature !== undefined && sig !== lastSignature) {
            if (listRequest || !canRefreshTaskContent() || !await refreshList(location.href, undefined, { background: true })) return;
            if (ai > lastAiCount) toast(`AI menambahkan ${ai - lastAiCount} tugas`);
        }

        lastSignature = sig;
        lastAiCount = ai;
    } catch {
        // The next check retries after a network failure.
    } finally {
        checking = false;
    }
}

if (list?.dataset.signatureUrl) {
    syncSignature();
    setInterval(syncSignature, 15_000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncSignature();
    });
}
