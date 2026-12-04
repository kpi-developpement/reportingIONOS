// Courbe d'évolution mensuelle (canvas) — 3 vues : courbes, barres empilées, cumul.
// Annotations automatiques (pics, moyenne, totaux), chiffres clés, info-bulle détaillée, clavier.
//
// Perf : 3 calques hors écran dessinés une fois par changement de données/taille
//   grille → séries → annotations. L'animation d'entrée ne fait que recopier ces calques
//   (drawImage découpé), et le survol ne dessine que la colonne active.
import { prefersReducedMotion, tween } from '../../ui/animation/motion.js';
import { formatMoney, formatCompact, formatPercent, formatSignedPercent, monthLabel } from '../../ui/text/format.js';
import { seriesStyle, MONTHS_SHORT, MONTHS_FULL } from './series.js';

// Encres du canvas : lues dans le thème (bleu Kyntus / vert Tesseo) au démarrage.
const INK = {};
function readInk(el) {
    const css = getComputedStyle(el);
    const v = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
    const light = v('--u-brand-light-rgb', '147 197 253');
    const brand = v('--u-brand-rgb', '37 99 235');
    Object.assign(INK, {
        axis: v('--u-dark-ink-muted', '#8a9dc8'), month: v('--u-dark-ink-soft', '#b6c7ec'),
        grid: `rgb(${light} / 0.09)`, faint: `rgb(${light} / 0.04)`, base: `rgb(${light} / 0.26)`,
        hover: `rgb(${light} / 0.55)`, band: `rgb(${light} / 0.16)`, bandTop: `rgb(${light} / 0)`,
        dot: v('--u-dark-2', '#0a1838'), label: v('--u-brand-pale', '#bfdbfe'), avg: `rgb(${light} / 0.55)`,
        brand: `rgb(${brand})`, brandPill: `rgb(${brand} / 0.92)`, navy: v('--u-navy', '#0b1f4d'), pillDark: `rgb(${v('--u-dark-3-rgb', '5 13 34')} / 0.85)`,
    });
}
const MODE_LABEL = { lines: 'vue courbes', bars: 'vue barres empilées', cumul: 'vue cumul' };
const METRIC_LABEL = { total: 'Total net', brut: 'Total brut' };
const MONTH_NAME = MONTHS_FULL.map((m) => m.split('· ')[1] || m);

export function initEvolutionChart(root = document, data = {}) {
    const section = root.querySelector('[data-u-evolution]');
    if (!section) return;
    readInk(section);

    const canvas = section.querySelector('[data-u-evolution-canvas]');
    const stage = section.querySelector('[data-u-evolution-stage]');
    const tooltip = section.querySelector('[data-u-evolution-tooltip]');
    const yearSelect = section.querySelector('[data-u-evolution-year]');
    const caption = section.querySelector('[data-u-evolution-caption]');
    const legendChips = section.querySelectorAll('[data-u-legend]');
    const allChip = section.querySelector('[data-u-legend-all]');
    const ctx = canvas.getContext('2d');

    const layers = ['grid', 'series', 'annot'].map(() => document.createElement('canvas'));
    const [gridLayer, seriesLayer, annotLayer] = layers;
    const gctx = gridLayer.getContext('2d');
    const sctx = seriesLayer.getContext('2d');
    const actx = annotLayer.getContext('2d');

    const types = data.types || ['RACC', 'SAV', 'PRESTA'];
    const SERIES = types.map(seriesStyle);
    const chartData = data.chart || {};

    const state = {
        year: yearSelect ? yearSelect.value : String(data.defaultYear),
        metric: 'total',
        mode: 'lines',
        visible: Object.fromEntries(types.map((t) => [t, true])),
        hover: -1,
        progress: 1,
        annot: 1,
    };
    const layout = { w: 0, h: 0, dpr: 1, padL: 78, padR: 26, padT: 36, padB: 48 };
    let geom = null;
    let cancelAnim = () => {};

    // --- Données -------------------------------------------------------------
    const raw = (key) => {
        const s = (chartData[state.year] || {})[key] || {};
        return Array.isArray(s[state.metric]) ? s[state.metric] : new Array(12).fill(0);
    };
    const cumulate = (arr) => { let acc = 0; return arr.map((v) => (acc += v)); };
    const shown = () => SERIES.filter((s) => state.visible[s.key]);
    const monthSums = () => Array.from({ length: 12 }, (_, i) => shown().reduce((a, s) => a + (raw(s.key)[i] || 0), 0));

    function niceMax(v) {
        if (v <= 0) return 1000;
        const base = Math.pow(10, Math.floor(Math.log10(v)));
        const step = [1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].find((s) => v / base <= s) || 10;
        return step * base;
    }

    // --- Petits outils de dessin ---------------------------------------------
    const rrect = (c, x, y, w, h, r) => {
        c.beginPath();
        if (c.roundRect) c.roundRect(x, y, w, h, r); else c.rect(x, y, w, h);
    };
    function pill(c, x, y, text, { bg, fg = '#fff', align = 'center' } = {}) {
        c.font = '800 10.5px "JetBrains Mono", monospace';
        const pw = c.measureText(text).width + 14;
        const ph = 20;
        let px = align === 'center' ? x - pw / 2 : align === 'right' ? x - pw : x;
        px = Math.max(layout.padL - 4, Math.min(layout.w - layout.padR - pw + 4, px));
        rrect(c, px, y - ph / 2, pw, ph, 10);
        c.fillStyle = bg; c.fill();
        c.fillStyle = fg; c.textAlign = 'center'; c.textBaseline = 'middle';
        c.fillText(text, px + pw / 2, y + 0.5);
        return { x: px, y: y - ph / 2, w: pw, h: ph };
    }
    const overlaps = (a, list) => list.some((b) => a.x < b.x + b.w + 4 && b.x < a.x + a.w + 4 && a.y < b.y + b.h + 2 && b.y < a.y + a.h + 2);
    function traceCurve(c, points, yBase, yTop) {
        const clampY = (v) => Math.max(yTop, Math.min(yBase, v));
        c.moveTo(points[0].x, points[0].y);
        for (let i = 0; i < points.length - 1; i++) {
            const p0 = points[i - 1] || points[i];
            const p1 = points[i];
            const p2 = points[i + 1];
            const p3 = points[i + 2] || p2;
            let c1y = clampY(p1.y + (p2.y - p0.y) / 6);
            let c2y = clampY(p2.y - (p3.y - p1.y) / 6);
            if (p1.val === 0 && p2.val === 0) { c1y = yBase; c2y = yBase; }
            c.bezierCurveTo(p1.x + (p2.x - p0.x) / 6, c1y, p2.x - (p3.x - p1.x) / 6, c2y, p2.x, p2.y);
        }
    }

    // --- Calques (recalculés quand données / filtres / taille changent) -------
    function render() {
        const { w, h, dpr, padL, padR, padT, padB } = layout;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;
        const yBase = padT + plotH;
        const bars = state.mode === 'bars';
        const colW = plotW / (bars ? 12 : 11);
        const xAt = (i) => padL + (bars ? colW * (i + 0.5) : colW * i);

        const lines = shown().map((s) => ({ s, vals: state.mode === 'cumul' ? cumulate(raw(s.key)) : raw(s.key) }));
        const sums = monthSums();
        // Les mois pas encore importés (fin d'année) ne sont pas tracés comme des zéros.
        let last = 11;
        while (last > 1 && sums[last] === 0) last--;
        let top = 0;
        if (bars) top = Math.max(...sums);
        else lines.forEach(({ vals }) => vals.forEach((v) => { if (v > top) top = v; }));
        const maxY = niceMax(top * 1.14);
        const yAt = (v) => yBase - (v / maxY) * plotH;
        lines.forEach((l) => { l.pts = l.vals.map((v, i) => ({ x: xAt(i), y: yAt(v), val: v })); });
        geom = { plotW, plotH, yBase, colW, xAt, yAt, lines, sums, bars, last };

        layers.forEach((layer) => { layer.width = canvas.width; layer.height = canvas.height; });
        [gctx, sctx, actx].forEach((c) => c.setTransform(dpr, 0, 0, dpr, 0, 0));

        // Grille + graduations
        gctx.font = '600 11px "JetBrains Mono", monospace';
        gctx.textAlign = 'right'; gctx.textBaseline = 'middle';
        for (let t = 0; t <= 5; t++) {
            const y = Math.round(yBase - (plotH / 5) * t) + 0.5;
            gctx.beginPath(); gctx.moveTo(padL, y); gctx.lineTo(w - padR, y);
            gctx.strokeStyle = t === 0 ? INK.base : INK.grid; gctx.lineWidth = 1; gctx.stroke();
            gctx.fillStyle = INK.axis;
            gctx.fillText(formatCompact((maxY / 5) * t), padL - 10, y);
        }
        gctx.textAlign = 'center'; gctx.textBaseline = 'top';
        gctx.font = '700 11.5px "Inter", sans-serif';
        const labelStep = colW < 36 ? 2 : 1;
        for (let i = 0; i < 12; i++) {
            const x = Math.round(xAt(i)) + 0.5;
            if (!bars) {
                gctx.beginPath(); gctx.moveTo(x, padT); gctx.lineTo(x, yBase);
                gctx.strokeStyle = INK.faint; gctx.lineWidth = 1; gctx.stroke();
            }
            gctx.fillStyle = INK.month;
            if (i % labelStep === 0) gctx.fillText(MONTHS_SHORT[i], x, yBase + 14);
        }

        // Séries
        if (bars) drawBars(); else drawLines();
        // Annotations
        drawAnnotations();
        compose();
        updateStats();
        updateCaption();
        document.dispatchEvent(new CustomEvent('u:chart-change', { detail: { year: state.year, metric: state.metric, visible: shown().map((s) => s.key) } }));
    }

    function drawLines() {
        const { yBase, lines, last } = geom;
        const { padT } = layout;
        const cumul = state.mode === 'cumul';
        lines.forEach(({ s, pts: all }) => {
            const pts = all.slice(0, last + 1);
            const grad = sctx.createLinearGradient(0, padT, 0, yBase);
            grad.addColorStop(0, s.fillTop); grad.addColorStop(1, s.fillBottom);
            sctx.beginPath(); traceCurve(sctx, pts, yBase, padT);
            sctx.lineTo(pts[pts.length - 1].x, yBase); sctx.lineTo(pts[0].x, yBase); sctx.closePath();
            sctx.globalAlpha = lines.length > 1 ? 0.75 : 1;
            sctx.fillStyle = grad; sctx.fill();
            sctx.globalAlpha = 1;

            sctx.save();
            sctx.beginPath(); traceCurve(sctx, pts, yBase, padT);
            sctx.strokeStyle = s.color; sctx.lineWidth = 2.8; sctx.lineJoin = 'round';
            sctx.shadowColor = s.glow; sctx.shadowBlur = 12; sctx.stroke();
            sctx.restore();

            pts.forEach((pt, i) => {
                if (pt.val === 0 || (cumul && i % 3 !== 2 && i !== last)) return;
                sctx.beginPath(); sctx.arc(pt.x, pt.y, 3.6, 0, Math.PI * 2);
                sctx.fillStyle = INK.dot; sctx.fill();
                sctx.lineWidth = 2.5; sctx.strokeStyle = s.color; sctx.stroke();
            });
        });
    }

    function drawBars() {
        const { colW, xAt, yAt, yBase, lines } = geom;
        const bw = Math.max(8, Math.min(40, colW * 0.56));
        for (let i = 0; i < 12; i++) {
            let y0 = yBase;
            const segs = lines.map(({ s, vals }) => ({ s, v: vals[i] })).filter((g) => g.v > 0);
            segs.forEach(({ s, v }, k) => {
                const hgt = yBase - yAt(v);
                const topSeg = k === segs.length - 1;
                const y = y0 - hgt;
                const grad = sctx.createLinearGradient(0, y, 0, y0);
                grad.addColorStop(0, s.color); grad.addColorStop(1, s.fillTop.replace(/[\d.]+\)$/, '0.75)'));
                sctx.beginPath();
                if (topSeg && sctx.roundRect) sctx.roundRect(xAt(i) - bw / 2, y, bw, Math.max(1, hgt - (k ? 1.5 : 0)), [7, 7, 2, 2]);
                else sctx.rect(xAt(i) - bw / 2, y, bw, Math.max(1, hgt - (k ? 1.5 : 0)));
                sctx.fillStyle = grad; sctx.fill();
                y0 = y;
            });
        }
    }

    function drawAnnotations() {
        const { xAt, yAt, lines, sums, colW, yBase } = geom;
        const { w, padR } = layout;
        const placed = [];
        actx.lineWidth = 1.5;

        const avgLine = (values) => {
            const active = values.filter((v) => v > 0);
            if (!active.length) return () => {};
            const avg = active.reduce((a, b) => a + b, 0) / active.length;
            const y = Math.round(yAt(avg)) + 0.5;
            actx.save();
            actx.setLineDash([6, 6]);
            actx.beginPath(); actx.moveTo(layout.padL, y); actx.lineTo(w - padR, y);
            actx.strokeStyle = INK.avg; actx.stroke();
            actx.restore();
            // Étiquette posée SUR la ligne (appelée après les autres étiquettes) : on teste chaque colonne et
            // on garde celle qui ne touche aucune étiquette ni le haut d'une barre / la courbe.
            return () => {
                const text = `Moyenne · ${formatCompact(avg)}`;
                actx.font = '800 10.5px "JetBrains Mono", monospace';
                const pw = actx.measureText(text).width + 14;
                const reach = state.mode === 'bars' ? colW * 0.36 : colW / 2;
                const clampX = (x) => Math.max(layout.padL - 4, Math.min(w - padR - pw + 4, x - pw / 2));
                let best = values.length - 1;
                let bestCost = Infinity;
                for (let i = values.length - 1; i >= 0; i--) {
                    const box = { x: clampX(xAt(i)), y: y - 10, w: pw, h: 20 };
                    let cost = overlaps(box, placed) ? 1000 : 0;
                    values.forEach((v, j) => {
                        const near = xAt(j) + reach > box.x && xAt(j) - reach < box.x + box.w;
                        if (near && v > 0 && Math.abs(yAt(v) - y) < 16) cost += 1;
                    });
                    if (cost < bestCost) { bestCost = cost; best = i; }
                }
                placed.push(pill(actx, xAt(best), y, text, { bg: INK.brandPill }));
            };
        };

        if (state.mode === 'bars') {
            const avgLabel = avgLine(sums);
            const max = Math.max(...sums);
            sums.forEach((v, i) => {
                if (v <= 0) return;
                const isPeak = v === max;
                if (colW < 44 && !isPeak) return;
                const r = pill(actx, xAt(i), yAt(v) - 14, isPeak ? `★ ${formatCompact(v)}` : formatCompact(v), {
                    bg: isPeak ? '#f59e0b' : INK.pillDark, fg: isPeak ? INK.navy : INK.label,
                });
                placed.push(r);
            });
            avgLabel();
            return;
        }

        if (state.mode === 'cumul') {
            // Valeur finale de chaque série, étiquettes poussées pour ne pas se chevaucher.
            const ends = lines.map(({ s, pts }) => {
                let last = 11;
                while (last > 0 && raw(s.key)[last] === 0) last--;
                return { s, pt: pts[last] };
            }).sort((a, b) => a.pt.y - b.pt.y);
            let prevY = -Infinity;
            ends.forEach(({ s, pt }) => {
                const y = Math.max(pt.y - 16, prevY + 24);
                prevY = y;
                pill(actx, pt.x, y, `${s.key} ${formatCompact(pt.val)}`, { bg: s.color, align: pt.x > w * 0.7 ? 'right' : 'center' });
            });
            return;
        }

        // Courbes : moyenne si une seule série, pic de chaque série.
        if (lines.length === 1) avgLine(lines[0].vals)();
        lines.forEach(({ s, pts }) => {
            const peak = pts.reduce((a, b) => (b.val > a.val ? b : a));
            if (peak.val <= 0) return;
            const text = `Pic ${formatCompact(peak.val)}`;
            actx.font = '800 10.5px "JetBrains Mono", monospace';
            const pw = actx.measureText(text).width + 14;
            const tryAt = (y) => ({ x: Math.max(layout.padL - 4, Math.min(w - padR - pw + 4, peak.x - pw / 2)), y: y - 10, w: pw, h: 20 });
            let y = peak.y - 18;
            if (overlaps(tryAt(y), placed) || y < 12) y = peak.y + 20;
            if (overlaps(tryAt(y), placed) || y > yBase - 6) return;
            actx.beginPath(); actx.arc(peak.x, peak.y, 7.5, 0, Math.PI * 2);
            actx.strokeStyle = s.color; actx.lineWidth = 1.5; actx.stroke();
            placed.push(pill(actx, peak.x, y, text, { bg: s.color }));
        });
    }

    // Assemble les calques + la colonne survolée. Appelé à chaque frame d'animation / survol.
    function compose() {
        if (!geom) return;
        const { dpr, padL, padT } = layout;
        const W = canvas.width;
        const H = canvas.height;
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, W, H);
        ctx.drawImage(gridLayer, 0, 0);
        if (geom.bars) {
            const cut = Math.round((geom.yBase - geom.yBase * state.progress) * dpr);
            if (cut < H) ctx.drawImage(seriesLayer, 0, cut, W, H - cut, 0, cut, W, H - cut);
        } else {
            const cut = Math.min(W, Math.round((padL - 8 + (geom.plotW + 16) * state.progress) * dpr));
            if (cut > 0) ctx.drawImage(seriesLayer, 0, 0, cut, H, 0, 0, cut, H);
        }
        if (state.annot > 0) {
            ctx.globalAlpha = state.annot;
            ctx.drawImage(annotLayer, 0, 0);
            ctx.globalAlpha = 1;
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const i = state.hover;
        if (i < 0) return;
        const x = geom.xAt(i);
        const colW = geom.colW;

        const band = ctx.createLinearGradient(0, padT, 0, geom.yBase);
        band.addColorStop(0, INK.bandTop);
        band.addColorStop(1, INK.band);
        ctx.fillStyle = band;
        ctx.fillRect(x - colW / 2, padT - 10, colW, geom.yBase - padT + 10);
        if (!geom.bars) {
            ctx.beginPath(); ctx.moveTo(x, padT - 10); ctx.lineTo(x, geom.yBase);
            ctx.strokeStyle = INK.hover; ctx.lineWidth = 1.5; ctx.stroke();
        }

        rrect(ctx, x - 23, geom.yBase + 8, 46, 22, 11);
        ctx.fillStyle = INK.brand; ctx.fill();
        ctx.font = '800 12px "Inter", sans-serif';
        ctx.textAlign = 'center'; ctx.textBaseline = 'top';
        ctx.fillStyle = '#fff';
        ctx.fillText(MONTHS_SHORT[i], x, geom.yBase + 13);

        if (geom.bars || i > geom.last) return;
        geom.lines.forEach(({ s, pts }) => {
            const pt = pts[i];
            ctx.beginPath(); ctx.arc(pt.x, pt.y, 10, 0, Math.PI * 2); ctx.fillStyle = s.fillTop; ctx.fill();
            ctx.beginPath(); ctx.arc(pt.x, pt.y, 5, 0, Math.PI * 2);
            ctx.fillStyle = INK.dot; ctx.fill();
            ctx.lineWidth = 2.5; ctx.strokeStyle = s.color; ctx.stroke();
        });
    }

    // --- Chiffres clés + légende + sous-titre ---------------------------------
    const statEl = (k) => section.querySelector(`[data-u-stat="${k}"]`);
    function setStat(k, value, note = '', tone = '') {
        const el = statEl(k);
        if (!el) return;
        el.querySelector('[data-u-stat-value]').textContent = value;
        const n = el.querySelector('[data-u-stat-note]');
        n.textContent = note;
        n.className = tone ? `is-${tone}` : '';
    }
    function updateStats() {
        const sums = monthSums();
        const total = sums.reduce((a, b) => a + b, 0);
        const active = sums.map((v, i) => [v, i]).filter(([v]) => v > 0);
        statEl('total').querySelector('[data-u-stat-label]').textContent = `${METRIC_LABEL[state.metric]} ${state.year}`;
        setStat('total', `${formatMoney(total)} €`, `${active.length} mois actif${active.length > 1 ? 's' : ''}`);
        if (!active.length) {
            setStat('avg', '—'); setStat('best', '—'); setStat('last', '—');
            return;
        }
        setStat('avg', `${formatMoney(total / active.length)} €`, 'par mois actif');
        const [bv, bi] = active.reduce((a, b) => (b[0] > a[0] ? b : a));
        setStat('best', `${monthLabel(bi)} · ${formatCompact(bv)}`, `${formatPercent((bv / total) * 100)} % de l'année`);
        const [lv, li] = active[active.length - 1];
        const before = li > 0 ? sums[li - 1] : 0;
        if (before > 0) {
            const ch = ((lv - before) / before) * 100;
            setStat('last', `${monthLabel(li)} · ${formatCompact(lv)}`, `${formatSignedPercent(ch)} % vs ${monthLabel(li - 1)}`, ch >= 0 ? 'up' : 'down');
        } else {
            setStat('last', `${monthLabel(li)} · ${formatCompact(lv)}`, 'pas de mois précédent');
        }
    }
    function updateCaption() {
        const keys = shown().map((s) => s.key);
        caption.textContent = `${METRIC_LABEL[state.metric]} · ${state.year} · ${keys.join(' + ')} · ${MODE_LABEL[state.mode]}`;
        SERIES.forEach((s) => {
            const el = section.querySelector(`[data-u-legend-sum="${s.key}"]`);
            if (el) el.textContent = formatCompact(raw(s.key).reduce((a, b) => a + b, 0));
        });
        legendChips.forEach((chip) => chip.setAttribute('aria-pressed', String(state.visible[chip.dataset.uLegend])));
        allChip?.setAttribute('aria-pressed', String(keys.length === types.length));
    }

    // --- Animation / taille ------------------------------------------------------
    function animate() {
        cancelAnim();
        render();
        if (prefersReducedMotion()) { state.progress = 1; state.annot = 1; compose(); return; }
        state.progress = 0; state.annot = 0;
        cancelAnim = tween(1000, (p) => {
            state.progress = Math.min(1, p / 0.78);
            state.annot = Math.max(0, (p - 0.78) / 0.22);
            compose();
        });
    }

    function resize() {
        const rect = stage.getBoundingClientRect();
        layout.dpr = Math.min(window.devicePixelRatio || 1, 2);
        layout.w = Math.max(300, rect.width);
        layout.h = Math.max(240, rect.height);
        layout.padL = layout.w < 520 ? 54 : 78;
        layout.padR = layout.w < 520 ? 14 : 26;
        canvas.width = Math.round(layout.w * layout.dpr);
        canvas.height = Math.round(layout.h * layout.dpr);
        render();
    }

    // --- Info-bulle ------------------------------------------------------------
    let ttSize = { w: 240, h: 140 };
    function fillTooltip(i) {
        const cumul = state.mode === 'cumul';
        const sums = monthSums();
        const rows = shown().map((s) => {
            const r = raw(s.key);
            const v = cumul ? cumulate(r)[i] : r[i];
            const share = sums[i] > 0 ? (r[i] / sums[i]) * 100 : 0;
            let note;
            if (cumul) note = `<span class="u-evolution__tt-note">+${formatCompact(r[i])} ce mois</span>`;
            else if (i > 0 && r[i - 1] > 0) {
                const ch = ((r[i] - r[i - 1]) / r[i - 1]) * 100;
                note = `<span class="u-evolution__tt-note ${ch >= 0 ? 'is-up' : 'is-down'}">${ch >= 0 ? '▲' : '▼'} ${formatSignedPercent(ch)} %</span>`;
            } else note = `<span class="u-evolution__tt-note">${formatPercent(share)} %</span>`;
            return `<div class="u-evolution__tt-row"><span class="u-evolution__tt-name"><span class="u-evolution__tt-dot" style="background:${s.color};box-shadow:0 0 8px ${s.color}"></span>${s.key}</span><span class="u-evolution__tt-val">${formatMoney(v)} €</span>${note}</div>`;
        }).join('');
        let total = '';
        if (shown().length > 1) {
            const v = cumul ? cumulate(sums)[i] : sums[i];
            let note = '';
            if (!cumul && i > 0 && sums[i - 1] > 0) {
                const ch = ((sums[i] - sums[i - 1]) / sums[i - 1]) * 100;
                note = `<span class="u-evolution__tt-note ${ch >= 0 ? 'is-up' : 'is-down'}">${formatSignedPercent(ch)} % vs ${monthLabel(i - 1)}</span>`;
            }
            total = `<div class="u-evolution__tt-total"><span>${cumul ? 'Cumul total' : 'Total du mois'}</span><span>${formatMoney(v)} €</span>${note}</div>`;
        }
        const head = cumul ? `Cumul fin ${MONTH_NAME[i].toLowerCase()} ${state.year}` : `${MONTH_NAME[i]} ${state.year} · ${MONTHS_SHORT[i]}`;
        tooltip.innerHTML = `<div class="u-evolution__tt-head">${head}</div>${rows}${total}`;
        ttSize = { w: tooltip.offsetWidth || 240, h: tooltip.offsetHeight || 140 };
    }
    function placeTooltip(relX, relY) {
        let left = relX + 18;
        if (left + ttSize.w > layout.w - 10) left = relX - ttSize.w - 18;
        const top = Math.max(10, Math.min(layout.h - ttSize.h - 10, relY - ttSize.h / 2));
        tooltip.style.translate = `${Math.max(10, left)}px ${top}px`;
        tooltip.classList.add('is-visible');
    }
    function setHover(i, { emit = true } = {}) {
        if (i === state.hover) return;
        state.hover = i;
        if (i >= 0) fillTooltip(i);
        compose();
        if (emit) document.dispatchEvent(new CustomEvent('u:chart-hover', { detail: { index: i } }));
    }
    const indexAt = (relX) => {
        if (geom?.bars) return Math.max(0, Math.min(11, Math.floor((relX - layout.padL) / geom.colW)));
        return Math.max(0, Math.min(11, Math.round((relX - layout.padL) / (geom?.colW || 1))));
    };
    function hide() {
        setHover(-1);
        tooltip.classList.remove('is-visible');
    }

    let pending = null;
    function onFrame() {
        const { clientX, clientY } = pending;
        pending = null;
        const r = canvas.getBoundingClientRect();
        const relX = clientX - r.left;
        setHover(indexAt(relX));
        placeTooltip(relX, clientY - r.top);
    }
    canvas.addEventListener('pointermove', (e) => {
        const first = pending === null;
        pending = { clientX: e.clientX, clientY: e.clientY };
        if (first) requestAnimationFrame(onFrame);
    });
    canvas.addEventListener('pointerleave', () => { pending = null; hide(); });

    // Clavier : ← → / Début / Fin parcourent les mois.
    canvas.addEventListener('keydown', (e) => {
        const map = { ArrowRight: 1, ArrowLeft: -1 };
        let i = state.hover;
        if (e.key in map) i = i < 0 ? (map[e.key] > 0 ? 0 : 11) : Math.max(0, Math.min(11, i + map[e.key]));
        else if (e.key === 'Home') i = 0;
        else if (e.key === 'End') i = 11;
        else if (e.key === 'Escape') { hide(); return; }
        else return;
        e.preventDefault();
        setHover(i);
        placeTooltip(geom.xAt(i), layout.padT + 30);
    });
    canvas.addEventListener('blur', hide);

    // Survol venu d'un autre composant (carte de chaleur) : colonne mise en avant, sans info-bulle.
    document.addEventListener('u:month-hover', (e) => {
        tooltip.classList.remove('is-visible');
        setHover(e.detail.index, { emit: false });
    });

    // --- Filtres ----------------------------------------------------------------
    const refresh = () => { state.hover = -1; tooltip.classList.remove('is-visible'); animate(); };

    section.addEventListener('u:segmented-change', (e) => {
        const { name, value } = e.detail;
        if (name === 'mode') state.mode = value;
        if (name === 'metric') state.metric = value;
        refresh();
    });
    legendChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const key = chip.dataset.uLegend;
            const visibleCount = Object.values(state.visible).filter(Boolean).length;
            if (state.visible[key] && visibleCount === 1) return; // toujours au moins une série
            state.visible[key] = !state.visible[key];
            refresh();
        });
    });
    allChip?.addEventListener('click', () => {
        if (types.every((t) => state.visible[t])) return;
        types.forEach((t) => { state.visible[t] = true; });
        refresh();
    });
    yearSelect?.addEventListener('change', () => { state.year = yearSelect.value; refresh(); });

    // --- Démarrage ----------------------------------------------------------------
    resize();
    let resizeRaf = 0;
    const onResize = () => { cancelAnimationFrame(resizeRaf); resizeRaf = requestAnimationFrame(resize); };
    if ('ResizeObserver' in window) new ResizeObserver(onResize).observe(stage);
    else window.addEventListener('resize', onResize);

    state.progress = 0; state.annot = 0; compose();
    if (section.classList.contains('is-visible')) animate();
    else section.addEventListener('u:revealed', animate, { once: true });
}
