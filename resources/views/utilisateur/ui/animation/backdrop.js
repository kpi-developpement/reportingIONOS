// Fond vivant : parallax des halos + grille interactive qui suit la souris.
//  - projecteur : halo rond qui suit la souris (lissé) et révèle une grille plus vive ;
//  - case active : se cale sur la case survolée et glisse (transition CSS) ;
//  - traînée : les cases quittées s'éteignent doucement (Web Animations sur opacity) ;
//  - onde : un clic sur le fond envoie un anneau.
// Une seule boucle rAF, arrêtée dès que tout est immobile : 0 coût au repos.
// Tout passe par transform / opacity → composé par le GPU, jamais repeint.
import { prefersReducedMotion } from './motion.js';

const TRAIL_SIZE = 14;
const EMPTY_TARGET = '.u-body, .u-shell, .u-container, .u-footer, main';

export function initBackdrop(root = document) {
    const el = root.querySelector('[data-u-backdrop]');
    if (!el || prefersReducedMotion() || !window.matchMedia('(pointer: fine)').matches) return;

    const spot = el.querySelector('[data-u-grid-spot]');
    const spotInner = el.querySelector('[data-u-grid-spot-inner]');
    const cell = el.querySelector('[data-u-grid-cell]');
    const trail = el.querySelector('[data-u-grid-trail]');
    const blobs = [...el.querySelectorAll('[data-depth]')].map((b) => ({ el: b, depth: parseFloat(b.dataset.depth) }));

    const cssNum = (name, fallback) => parseFloat(getComputedStyle(spot || el).getPropertyValue(name)) || fallback;
    const grid = cssNum('--u-grid', 56);
    const radius = cssNum('--r', 280);

    // Réserve de cases « fantômes » pour la traînée (créées une fois, réutilisées en boucle).
    const ghosts = trail ? Array.from({ length: TRAIL_SIZE }, () => {
        const g = document.createElement('span');
        g.className = 'u-backdrop__ghost';
        trail.appendChild(g);
        return g;
    }) : [];
    let ghostIndex = 0;
    const pulses = Array.from({ length: 3 }, () => {
        const p = document.createElement('span');
        p.className = 'u-backdrop__pulse';
        el.appendChild(p);
        return p;
    });
    let pulseIndex = 0;

    const target = { x: innerWidth / 2, y: innerHeight / 3 };
    const pos = { ...target };
    let running = false;
    let lastBlobUpdate = 0;
    let cellKey = '';

    const loop = (now) => {
        pos.x += (target.x - pos.x) * 0.18;
        pos.y += (target.y - pos.y) * 0.18;
        if (spot) {
            const sx = pos.x - radius;
            const sy = pos.y - radius;
            spot.style.transform = `translate3d(${sx}px, ${sy}px, 0)`;
            // Le motif se répète toutes les « grid » px : un décalage modulo suffit à rester aligné.
            const ox = ((-sx % grid) + grid) % grid - grid;
            const oy = ((-sy % grid) + grid) % grid - grid;
            spotInner.style.transform = `translate3d(${ox}px, ${oy}px, 0)`;
        }

        // Les halos ont une transition CSS : on ne les met à jour que ~8 fois/s.
        if (now - lastBlobUpdate > 120) {
            lastBlobUpdate = now;
            const nx = (target.x / innerWidth) * 2 - 1;
            const ny = (target.y / innerHeight) * 2 - 1;
            blobs.forEach((b) => { b.el.style.translate = `${(nx * b.depth).toFixed(1)}px ${(ny * b.depth).toFixed(1)}px`; });
        }

        if (Math.abs(target.x - pos.x) > 0.3 || Math.abs(target.y - pos.y) > 0.3) requestAnimationFrame(loop);
        else running = false;
    };

    const moveCell = (x, y) => {
        if (!cell) return;
        const cx = Math.floor(x / grid) * grid;
        const cy = Math.floor(y / grid) * grid;
        const key = `${cx}:${cy}`;
        if (key === cellKey) return;
        // La case qu'on quitte laisse une trace qui s'éteint.
        if (cellKey && ghosts.length) {
            const [px, py] = cellKey.split(':');
            const g = ghosts[ghostIndex++ % ghosts.length];
            g.style.transform = `translate3d(${px}px, ${py}px, 0)`;
            g.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 1100, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
        }
        cellKey = key;
        cell.style.transform = `translate3d(${cx}px, ${cy}px, 0)`;
    };

    addEventListener('pointermove', (e) => {
        target.x = e.clientX;
        target.y = e.clientY;
        if (!el.classList.contains('is-pointer')) {
            // Première entrée : on place tout sans glissement depuis le coin.
            pos.x = target.x; pos.y = target.y;
            if (cell) { cell.style.transition = 'none'; moveCell(e.clientX, e.clientY); cell.offsetWidth; cell.style.transition = ''; }
            el.classList.add('is-pointer');
        } else {
            moveCell(e.clientX, e.clientY);
        }
        if (!running) { running = true; requestAnimationFrame(loop); }
    }, { passive: true });

    document.documentElement.addEventListener('pointerleave', () => {
        el.classList.remove('is-pointer');
        cellKey = '';
    });

    // Onde au clic sur une zone vide du fond.
    addEventListener('pointerdown', (e) => {
        if (!(e.target instanceof Element) || !e.target.matches(EMPTY_TARGET)) return;
        const p = pulses[pulseIndex++ % pulses.length];
        p.style.translate = `${e.clientX}px ${e.clientY}px`;
        p.animate(
            [{ transform: 'scale(0.3)', opacity: 0.9 }, { transform: 'scale(9)', opacity: 0 }],
            { duration: 900, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
        );
    }, { passive: true });
}
