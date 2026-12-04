// « Pouls de l'année » : courbe des 12 mois dans le bandeau.
//  - trace la courbe (SVG) du premier au dernier mois importé ;
//  - repère sur la période affichée (mois choisi, ou meilleur mois pour une année) ;
//  - survol d'un mois = sa valeur en bas ; clic = afficher ce mois partout (u:period-select).
import { formatCompact, formatSignedPercent, monthLabel } from '../../ui/text/format.js';

const W = 300;
const H = 92;
const TOP = 10;
const BOTTOM = 6;
const MONTH = /^M-(\d+)-(\d+)$/;
const YEAR = /^Y-(\d+)$/;

const xAt = (i) => (i / 11) * W;

// Courbe lissée (Catmull-Rom → Bézier), bornée pour ne pas dépasser le cadre.
function smoothPath(pts) {
    if (pts.length < 2) return '';
    const clampY = (y) => Math.max(TOP - 4, Math.min(H - BOTTOM, y));
    let d = `M${pts[0].x.toFixed(1)},${pts[0].y.toFixed(1)}`;
    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[i - 1] || pts[i];
        const p1 = pts[i];
        const p2 = pts[i + 1];
        const p3 = pts[i + 2] || p2;
        const c1x = p1.x + (p2.x - p0.x) / 6;
        const c1y = clampY(p1.y + (p2.y - p0.y) / 6);
        const c2x = p2.x - (p3.x - p1.x) / 6;
        const c2y = clampY(p2.y - (p3.y - p1.y) / 6);
        d += ` C${c1x.toFixed(1)},${c1y.toFixed(1)} ${c2x.toFixed(1)},${c2y.toFixed(1)} ${p2.x.toFixed(1)},${p2.y.toFixed(1)}`;
    }
    return d;
}

export function initYearPulse(root = document, data = {}) {
    const el = root.querySelector('[data-u-pulse]');
    if (!el) return;
    const types = data.types || [];
    const chart = data.chart || {};

    const area = el.querySelector('[data-u-pulse-area]');
    const line = el.querySelector('[data-u-pulse-line]');
    const glow = el.querySelector('[data-u-pulse-glow]');
    const cursor = el.querySelector('[data-u-pulse-cursor]');
    const peakEl = el.querySelector('[data-u-pulse-peak]');
    const hits = [...el.querySelectorAll('.u-pulse__hit')];
    const letters = [...el.querySelectorAll('.u-pulse__months span')];
    const kEl = el.querySelector('[data-u-pulse-k]');
    const vEl = el.querySelector('[data-u-pulse-v]');
    const trendEl = el.querySelector('[data-u-pulse-trend]');

    let year = el.dataset.year;
    let values = [];
    let ys = [];
    let selected = null; // index du mois affiché, ou null pour l'année
    let peak = -1;
    let activeCount = 0;

    const totalsFor = (y) => Array.from({ length: 12 }, (_, i) =>
        types.reduce((s, t) => s + (((chart[y] || {})[t] || {}).total?.[i] || 0), 0));

    function draw() {
        values = totalsFor(year);
        const max = Math.max(...values, 0);
        // Base resserrée sous le plus petit mois importé : les variations restent lisibles
        // même quand les mois sont proches (c'est un « pouls », les montants exacts sont à côté).
        const pos = values.filter((v) => v > 0);
        const min = pos.length > 1 ? Math.min(...pos) : 0;
        const floor = Math.max(0, min - (max - min) * 0.8);
        const span = max - floor || 1;
        ys = values.map((v) => (max > 0 ? TOP + (1 - Math.max(0, v - floor) / span) * (H - TOP - BOTTOM) : H - BOTTOM));
        const active = values.map((v, i) => (v > 0 ? i : -1)).filter((i) => i >= 0);
        peak = max > 0 ? values.indexOf(max) : -1;
        activeCount = active.length;

        let d = '';
        if (active.length > 1) {
            const first = active[0];
            const last = active[active.length - 1];
            const pts = [];
            for (let i = first; i <= last; i++) pts.push({ x: xAt(i), y: ys[i] });
            d = smoothPath(pts);
            area.setAttribute('d', `${d} L${xAt(last).toFixed(1)},${H} L${xAt(first).toFixed(1)},${H} Z`);
        } else {
            area.setAttribute('d', '');
        }
        line.setAttribute('d', d);
        glow.setAttribute('d', d);

        letters.forEach((s, i) => s.classList.toggle('is-on', values[i] > 0));
        hits.forEach((h, i) => {
            h.disabled = values[i] <= 0;
            h.setAttribute('aria-label', `${monthLabel(i)} ${year} : ${values[i] > 0 ? `${formatCompact(values[i])}` : 'non importé'}`);
        });

        // Étoile du meilleur mois (seulement s'il y a de quoi comparer)
        el.classList.toggle('has-peak', active.length > 1);
        if (peak >= 0) {
            peakEl.style.setProperty('--x', (peak / 11).toFixed(4));
            peakEl.style.setProperty('--y', (ys[peak] / H).toFixed(4));
        }

        // Tendance : dernier mois importé vs celui d'avant
        trendEl.className = 'u-pulse__trend';
        if (active.length > 1) {
            const last = active[active.length - 1];
            const prev = active[active.length - 2];
            const change = values[prev] > 0 ? ((values[last] - values[prev]) / values[prev]) * 100 : 0;
            trendEl.textContent = `${change >= 0 ? '▲' : '▼'} ${formatSignedPercent(change)} % ${monthLabel(last)}`;
            trendEl.classList.add(change >= 0 ? 'is-up' : 'is-down');
            trendEl.title = `${monthLabel(last)} comparé à ${monthLabel(prev)}`;
        } else {
            trendEl.textContent = active.length === 1 ? '1 mois importé' : '';
        }
    }

    // Repère + lecture en bas : mois survolé > mois affiché > meilleur mois de l'année.
    function show(i, kind) {
        letters.forEach((s, n) => s.classList.toggle('is-current', n === i));
        if (i == null || i < 0) {
            el.classList.remove('has-cursor');
            kEl.textContent = 'Aucun mois importé';
            vEl.textContent = '';
            return;
        }
        el.classList.add('has-cursor');
        cursor.style.setProperty('--x', (i / 11).toFixed(4));
        cursor.style.setProperty('--y', (ys[i] / H).toFixed(4));
        kEl.textContent = kind === 'peak' ? `Pic · ${monthLabel(i)}` : `${monthLabel(i)} ${year}`;
        vEl.textContent = values[i] > 0 ? formatCompact(values[i]) : '—';
    }
    const rest = () => (selected != null ? show(selected, 'month') : show(peak, activeCount > 1 ? 'peak' : 'month'));

    hits.forEach((h, i) => {
        h.addEventListener('pointerenter', () => { if (values[i] > 0) show(i, 'hover'); });
        h.addEventListener('focus', () => show(i, 'hover'));
        h.addEventListener('blur', rest);
        h.addEventListener('click', () => {
            const key = selected === i ? `Y-${year}` : `M-${year}-${i + 1}`;
            document.dispatchEvent(new CustomEvent('u:period-select', { detail: { key } }));
        });
    });
    el.querySelector('[data-u-pulse-stage]').addEventListener('pointerleave', rest);

    function apply(key) {
        const m = MONTH.exec(key || '');
        const y = m ? m[1] : (YEAR.exec(key || '') || [])[1];
        if (y && y !== year) { year = y; draw(); }
        selected = m ? Number(m[2]) - 1 : null;
        rest();
    }

    draw();
    apply(data.initialPeriod?.key);
    requestAnimationFrame(() => requestAnimationFrame(() => el.classList.add('is-drawn')));
    document.addEventListener('u:period-change', (e) => apply(e.detail.key));
}
