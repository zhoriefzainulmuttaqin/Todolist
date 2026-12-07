const compactAgenda = window.matchMedia('(max-width: 44rem)');
const otherViewportState = new WeakMap();

export function syncAgendaDisclosures(nextAgenda, previousAgenda) {
    for (const panel of nextAgenda?.querySelectorAll('[data-agenda-disclosure]') ?? []) {
        const key = CSS.escape(panel.dataset.agendaDisclosure);
        const previous = previousAgenda?.querySelector(`[data-agenda-disclosure="${key}"]`);
        panel.open = previous?.open ?? !compactAgenda.matches;
        if (previous && otherViewportState.has(previous)) {
            otherViewportState.set(panel, otherViewportState.get(previous));
        }
    }
}

compactAgenda.addEventListener('change', ({ matches }) => {
    for (const panel of document.querySelectorAll('[data-agenda-disclosure]')) {
        const previousChoice = otherViewportState.get(panel);
        otherViewportState.set(panel, panel.open);
        panel.open = previousChoice ?? !matches;
    }
});
