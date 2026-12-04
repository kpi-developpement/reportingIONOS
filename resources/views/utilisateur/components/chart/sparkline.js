// Mini-courbes des cartes KPI : tracé à l'apparition, point sur le mois choisi.
const W = 240;
const H = 48;
const PAD = 4;

export function initSparklines(root = document, data = {}) {
    const year = data.defaultYear;
    const chart = (data.chart && data.chart[year]) || {};

    root.querySelectorAll('[data-u-sparkline]').forEach((el) => {
        const values = (chart[el.dataset.uSparkline] || {}).total || new Array(12).fill(0);
        const max = Math.max(...values, 1);
        const pts = values.map((v, i) => [PAD + ((W - PAD * 2) * i) / 11, H - PAD - ((H - PAD * 2) * v) / max]);

        // On s'arrête au dernier mois importé (les mois à venir ne sont pas des zéros).
        let lastIdx = 11;
        while (lastIdx > 1 && values[lastIdx] === 0) lastIdx--;
        const drawn = pts.slice(0, lastIdx + 1);
        const line = drawn.map(([x, y], i) => `${i ? 'L' : 'M'}${x.toFixed(1)},${y.toFixed(1)}`).join(' ');
        const area = `${line} L${drawn[drawn.length - 1][0].toFixed(1)},${H} L${drawn[0][0].toFixed(1)},${H} Z`;

        const lineEl = el.querySelector('.u-sparkline__line');
        const dot = el.querySelector('.u-sparkline__dot');
        lineEl.setAttribute('d', line);
        el.querySelector('.u-sparkline__area').setAttribute('d', area);
        // Longueur approximative en unités viewBox (stroke non-scalé) pour l'animation de tracé.
        el.style.setProperty('--len', String(Math.ceil(lineEl.getTotalLength ? lineEl.getTotalLength() * 2 : 600)));

        const placeDot = (month) => {
            const p = pts[month] || pts[pts.length - 1];
            dot.setAttribute('cx', p[0]);
            dot.setAttribute('cy', p[1]);
        };
        const lastNonZero = values.reduce((acc, v, i) => (v > 0 ? i : acc), 11);
        placeDot(lastNonZero);

        const host = el.closest('.u-reveal');
        const draw = () => requestAnimationFrame(() => el.classList.add('is-drawn'));
        if (host && !host.classList.contains('is-visible')) host.addEventListener('u:revealed', draw, { once: true });
        else draw();

        document.addEventListener('u:period-change', (e) => {
            const m = /^M-\d+-(\d+)$/.exec(e.detail.key);
            placeDot(m ? parseInt(m[1], 10) - 1 : lastNonZero);
        });
    });
}
