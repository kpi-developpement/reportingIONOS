// Helpers de mouvement partagés par toutes les animations.
export const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

/** Anime une valeur de 0 à 1 sur `duration` ms et appelle `onFrame(progress)`. */
export function tween(duration, onFrame) {
    if (prefersReducedMotion()) { onFrame(1); return () => {}; }
    const start = performance.now();
    let id = null;
    const step = (now) => {
        const t = Math.min(1, (now - start) / duration);
        onFrame(easeOutCubic(t));
        if (t < 1) id = requestAnimationFrame(step);
    };
    id = requestAnimationFrame(step);
    return () => cancelAnimationFrame(id);
}
