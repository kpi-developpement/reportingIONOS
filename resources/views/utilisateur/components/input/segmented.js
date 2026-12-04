// Groupe exclusif : gère l'état actif et émet `u:segmented-change` { name, value }.
export function initSegmented(root = document) {
    root.querySelectorAll('[data-u-segmented]').forEach((group) => {
        group.addEventListener('click', (e) => {
            const btn = e.target.closest('.u-segmented__item');
            if (!btn || !group.contains(btn)) return;
            setSegmentedValue(group, btn.dataset.value);
            group.dispatchEvent(new CustomEvent('u:segmented-change', {
                bubbles: true,
                detail: { name: group.dataset.uSegmented, value: btn.dataset.value },
            }));
        });
    });
}

/** Active visuellement une valeur sans émettre d'événement (null = aucune). */
export function setSegmentedValue(group, value) {
    group.querySelectorAll('.u-segmented__item').forEach((b) => {
        const on = b.dataset.value === value;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', String(on));
    });
}
