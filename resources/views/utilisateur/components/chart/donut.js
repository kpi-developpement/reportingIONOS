// Anneau de répartition : tracé à l'apparition, survol d'un segment (centre = type + %),
// et mise à jour animée via updateDonut(el, { RACC: 123, … }).
const pctFmt = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export function updateDonut(el, values) {
    if (!el) return;
    const entries = Object.entries(values);
    const sum = entries.reduce((s, [, v]) => s + v, 0);
    const gap = entries.filter(([, v]) => v > 0).length > 1 ? 1.2 : 0;
    let offset = 0;
    el._values = values;
    entries.forEach(([type, v]) => {
        const pct = sum > 0 ? (v / sum) * 100 : 0;
        const seg = el.querySelector(`[data-u-donut-seg="${type}"]`);
        if (seg) {
            seg.style.setProperty('--len', Math.max(0, pct - gap).toFixed(3));
            seg.classList.toggle('is-zero', pct <= 0);
            seg.style.setProperty('--off', (-offset).toFixed(3));
        }
        offset += pct;
    });
}

export function initDonuts(root = document) {
    root.querySelectorAll('[data-u-donut]').forEach((el) => {
        const label = el.querySelector('[data-u-donut-label]');
        const value = el.querySelector('[data-u-donut-value]');
        const defaults = { label: label.textContent, value: value.textContent };

        const show = (l, v) => {
            label.textContent = l;
            value.textContent = v;
            value.classList.remove('is-swap'); void value.offsetWidth; value.classList.add('is-swap');
        };

        el.querySelectorAll('[data-u-donut-seg]').forEach((seg) => {
            seg.addEventListener('pointerenter', () => {
                seg.classList.add('is-hover');
                const vals = el._values || {};
                const sum = Object.values(vals).reduce((s, v) => s + v, 0);
                const t = seg.dataset.uDonutSeg;
                show(t, sum > 0 ? `${pctFmt.format(((vals[t] || 0) / sum) * 100)} %` : '0 %');
                el.dispatchEvent(new CustomEvent('u:donut-hover', { bubbles: true, detail: { type: t } }));
            });
            seg.addEventListener('pointerleave', () => {
                seg.classList.remove('is-hover');
                show(defaults.label, defaults.value);
                el.dispatchEvent(new CustomEvent('u:donut-hover', { bubbles: true, detail: { type: null } }));
            });
        });

        const host = el.closest('.u-reveal');
        const draw = () => requestAnimationFrame(() => el.classList.add('is-drawn'));
        if (host && !host.classList.contains('is-visible')) host.addEventListener('u:revealed', draw, { once: true });
        else draw();
    });
}
