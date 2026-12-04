// Compteur à rouleaux.
//  - initOdometers() : démarre la rotation quand le parent .u-reveal apparaît.
//  - setOdometer(el, value) : met à jour la valeur (les rouleaux tournent du chiffre actuel au nouveau).
const fmtCache = {};
function format(value, decimals) {
    const key = decimals;
    fmtCache[key] ??= new Intl.NumberFormat('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals, useGrouping: true });
    // Normalise les espaces (fr-FR utilise des espaces fines insécables) en espace simple.
    return fmtCache[key].format(value).replace(/[  ]/g, ' ').replace('−', '-');
}

const STRIP = '<span class="u-odo__strip"><span>0</span><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span><span>6</span><span>7</span><span>8</span><span>9</span></span>';

function shape(str) { return str.replace(/\d/g, '0'); }

function build(el, str, fromZero) {
    const chars = [...str];
    const digits = chars.filter((c) => /\d/.test(c)).length;
    let i = 0;
    el.querySelector('.u-odo__chars').innerHTML = chars.map((c) => {
        if (/\d/.test(c)) {
            i++;
            return `<span class="u-odo__digit" style="--d: ${fromZero ? 0 : c}; --i: ${digits - i}">${STRIP}</span>`;
        }
        return `<span class="u-odo__sep${c === ' ' ? ' is-space' : ''}">${c}</span>`;
    }).join('');
}

export function setOdometer(el, value) {
    if (!el) return;
    const decimals = parseInt(el.dataset.decimals || '2', 10);
    const str = format(value, decimals);
    const current = [...el.querySelectorAll('.u-odo__chars > *')].map((n) => (n.classList.contains('u-odo__digit') ? '0' : n.textContent)).join('');

    el.dataset.value = value;
    el.setAttribute('aria-label', `${str} €`);

    if (current !== shape(str)) {
        // Nombre de chiffres différent : on reconstruit puis on fait tourner depuis 0.
        build(el, str, true);
        void el.offsetWidth;
    }
    const digits = [...str].filter((c) => /\d/.test(c));
    el.querySelectorAll('.u-odo__digit').forEach((d, idx) => d.style.setProperty('--d', digits[idx]));
}

export function initOdometers(root = document) {
    root.querySelectorAll('[data-u-odometer]').forEach((el) => {
        const host = el.closest('.u-reveal');
        const start = () => requestAnimationFrame(() => el.classList.remove('is-idle'));
        if (host && !host.classList.contains('is-visible')) host.addEventListener('u:revealed', start, { once: true });
        else start();
    });
}
