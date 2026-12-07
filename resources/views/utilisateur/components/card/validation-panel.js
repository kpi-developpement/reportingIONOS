// Bloc « MT validé VF » : onglets par type, année, cumul + jauge et 12 mois.
// Données : clientData.validation = { types, years, data[année][type][0..11], defaultYear }.
// Suit aussi la période choisie dans le bandeau (u:period-change) et le survol des autres
// graphiques (u:month-hover / u:chart-hover). Les hauteurs passent par --att / --val (scaleY).
import { formatMoney, formatCompact, formatPercent, monthLabel } from '../../ui/text/format.js';
import { setSegmentedValue } from '../input/segmented.js';

export function initValidationPanel(root = document, data = {}) {
    const el = root.querySelector('[data-u-validation]');
    const v = data.validation;
    if (!el || !v || !Array.isArray(v.types) || v.types.length === 0) return;

    const $ = (s) => el.querySelector(s);
    const $$ = (s) => [...el.querySelectorAll(s)];
    const months = $$('[data-vf-month]');
    const plot = $('[data-vf-plot]');
    const tip = $('[data-vf-tip]');
    const yearGroup = el.querySelector('[data-u-segmented="vf-year"]');

    const state = { type: v.types[0].key, year: Number(v.defaultYear), picked: -1 };
    let entries = [];
    let max = 1;

    const meta = () => v.types.find((t) => t.key === state.type) || v.types[0];
    const num = (x) => (typeof x === 'number' && Number.isFinite(x) ? x : null);
    const sum = (list, key) => list.reduce((s, e) => s + (e && num(e[key]) !== null ? e[key] : 0), 0);
    const setText = (sel, text) => $$(sel).forEach((n) => { n.textContent = text; });
    const hasValue = (e) => !!e && (num(e.att) !== null || num(e.val) !== null);

    function render() {
        const m = meta();
        entries = v.data?.[state.year]?.[state.type] ?? Array(12).fill(null);
        const filled = entries.filter(hasValue);
        const empty = filled.length === 0;

        el.classList.toggle('is-empty', empty);
        $('[data-vf-empty]').hidden = !empty;
        setText('[data-vf-empty-type]', m.key);
        setText('[data-vf-year]', String(state.year));
        setText('[data-vf-type-label]', m.label);

        const [keyA, keyB] = m.b2b ? ['lie', 'wsf'] : ['mf', 'dv'];
        setText('[data-vf-label-a]', m.b2b ? 'DELTA LIE' : 'Montant facturé');
        setText('[data-vf-label-b]', m.b2b ? 'DELTA WSF' : 'DELTA VF');
        setText('[data-vf-formula]', m.b2b ? 'MT validé VF = DELTA LIE + DELTA WSF.' : 'MT validé VF = Montant facturé + DELTA VF.');

        const att = sum(entries, 'att');
        const val = sum(entries, 'val');
        const rate = att > 0 ? (val / att) * 100 : null;
        const clos = entries.filter((e) => e && e.etat === 'Clos').length;

        setText('[data-vf-total]', formatMoney(val));
        setText('[data-vf-att]', formatCompact(att));
        setText('[data-vf-a]', formatCompact(sum(entries, keyA)));
        setText('[data-vf-b]', formatCompact(sum(entries, keyB)));
        setText('[data-vf-clos]', `${clos} / ${filled.length}`);
        setText('[data-vf-rate]', rate === null ? '—' : `${formatPercent(rate)} %`);
        setText('[data-vf-rate-sub]', rate === null
            ? "Pas d'attachement saisi"
            : `validé sur ${filled.length} mois saisi${filled.length > 1 ? 's' : ''}`);
        $('[data-vf-gauge]').style.setProperty('--p', rate === null ? 0 : rate.toFixed(1));

        max = Math.max(1, ...entries.map((e) => Math.max(num(e?.att) ?? 0, num(e?.val) ?? 0)));
        months.forEach((btn, i) => {
            const e = entries[i];
            const a = num(e?.att);
            const s = num(e?.val);
            const none = !hasValue(e);
            btn.style.setProperty('--att', ((a ?? 0) / max).toFixed(4));
            btn.style.setProperty('--val', ((s ?? 0) / max).toFixed(4));
            btn.classList.toggle('is-empty', none);
            btn.classList.toggle('is-open', !!e && e.etat === 'En cours');
            btn.setAttribute('aria-label', none
                ? `${monthLabel(i)} : rien de saisi`
                : `${monthLabel(i)} : MT validé VF ${formatMoney(s ?? 0)} €, attachement ${formatMoney(a ?? 0)} €`
                    + (a ? `, ${formatPercent(((s ?? 0) / a) * 100)} %` : '')
                    + (e?.etat ? `, ${e.etat}` : ''));
        });
        pick(state.picked);
        hideTip();
    }

    // Infobulle (contenu construit avec textContent : aucune donnée injectée en HTML).
    function row(label, value) {
        const r = document.createElement('div');
        r.className = 'u-vf__tip-row';
        const k = document.createElement('span');
        k.textContent = label;
        const b = document.createElement('b');
        b.textContent = value;
        r.append(k, b);
        return r;
    }

    function showTip(i) {
        const e = entries[i];
        if (!hasValue(e)) { hideTip(); return; }
        const m = meta();
        const a = num(e.att) ?? 0;
        const s = num(e.val) ?? 0;

        const head = document.createElement('div');
        head.className = 'u-vf__tip-head';
        const title = document.createElement('span');
        title.textContent = `${monthLabel(i)} ${state.year}`;
        head.append(title);
        if (e.etat) {
            const badge = document.createElement('span');
            badge.className = `u-vf__tip-state ${e.etat === 'Clos' ? 'is-clos' : 'is-open'}`;
            badge.textContent = e.etat;
            head.append(badge);
        }
        tip.replaceChildren(
            head,
            row('MT validé VF', `${formatMoney(s)} €`),
            row('Attachement', `${formatMoney(a)} €`),
            row(m.b2b ? 'DELTA LIE' : 'Montant facturé', `${formatMoney(num(m.b2b ? e.lie : e.mf) ?? 0)} €`),
            row(m.b2b ? 'DELTA WSF' : 'DELTA VF', `${formatMoney(num(m.b2b ? e.wsf : e.dv) ?? 0)} €`),
            ...(a > 0 ? [row('Validé / attachement', `${formatPercent((s / a) * 100)} %`)] : []),
        );
        tip.hidden = false;

        const p = plot.getBoundingClientRect();
        const b = months[i].getBoundingClientRect();
        const w = tip.offsetWidth;
        const h = tip.offsetHeight;
        const x = Math.min(Math.max(b.left - p.left + b.width / 2 - w / 2, 0), Math.max(0, p.width - w));
        const barTop = b.top - p.top + (1 - Math.max(a, s) / max) * (b.height - 24);
        const y = Math.max(barTop - h - 8, -h + 30);
        tip.style.setProperty('--x', `${Math.round(x)}px`);
        tip.style.setProperty('--y', `${Math.round(y)}px`);
    }
    function hideTip() { tip.hidden = true; }

    function hover(i) {
        plot.classList.toggle('is-hovering', i >= 0);
        months.forEach((btn, k) => btn.classList.toggle('is-hover', k === i));
    }
    function pick(i) {
        state.picked = i;
        plot.classList.toggle('is-picking', i >= 0);
        months.forEach((btn, k) => btn.classList.toggle('is-picked', k === i));
    }

    months.forEach((btn, i) => {
        btn.addEventListener('pointerenter', () => { hover(i); showTip(i); });
        btn.addEventListener('focus', () => { hover(i); showTip(i); });
        btn.addEventListener('pointerleave', () => { hover(-1); hideTip(); });
        btn.addEventListener('blur', () => { hover(-1); hideTip(); });
    });

    el.addEventListener('u:segmented-change', (e) => {
        if (e.detail.name === 'vf-type') state.type = e.detail.value;
        else if (e.detail.name === 'vf-year') state.year = Number(e.detail.value);
        else return;
        render();
    });

    // Période du bandeau : « Y-2026 » (année) ou « M-2026-11 » (mois mis en avant).
    document.addEventListener('u:period-change', (e) => {
        const match = /^(?:Y|M)-(\d{4})(?:-(\d{1,2}))?$/.exec(e.detail?.key || '');
        if (!match) return;
        const year = Number(match[1]);
        state.picked = match[2] ? Number(match[2]) - 1 : -1;
        if (year !== state.year && v.years.includes(year)) {
            state.year = year;
            if (yearGroup) setSegmentedValue(yearGroup, String(year));
        }
        render();
    });

    // Survol synchronisé avec la carte de chaleur et la courbe.
    const follow = (e) => { if (!plot.matches(':hover')) hover(Number(e.detail?.index ?? -1)); };
    document.addEventListener('u:month-hover', follow);
    document.addEventListener('u:chart-hover', follow);

    render();
}
