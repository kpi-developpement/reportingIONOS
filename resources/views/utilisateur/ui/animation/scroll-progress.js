export function initScrollProgress(root = document) {
    const bar = root.querySelector('[data-u-scroll-progress]');
    if (!bar) return;
    let ticking = false;
    const update = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.setProperty('--progress', max > 0 ? (window.scrollY / max).toFixed(4) : 0);
        ticking = false;
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();
}
