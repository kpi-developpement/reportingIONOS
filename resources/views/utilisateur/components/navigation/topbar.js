// Barre de navigation : pastille glissante (suit le survol, revient sur l'onglet actif)
// et état « scrollé » (ombre renforcée).
export function initTopbar(root = document) {
    const bar = root.querySelector('[data-u-topbar]');
    const nav = root.querySelector('[data-u-nav]');
    if (!bar || !nav) return;

    const indicator = nav.querySelector('[data-u-nav-indicator]');
    const links = [...nav.querySelectorAll('.u-topbar__link')];
    const active = links.find((l) => l.classList.contains('is-active'));

    const moveTo = (link) => {
        links.forEach((l) => l.classList.toggle('is-under', l === link));
        if (!link) { indicator.style.setProperty('--o', 0); return; }
        indicator.style.setProperty('--x', `${link.offsetLeft}px`);
        indicator.style.setProperty('--w', `${link.offsetWidth}px`);
        indicator.style.setProperty('--o', 1);
    };

    links.forEach((l) => {
        l.addEventListener('pointerenter', () => moveTo(l));
        l.addEventListener('focus', () => moveTo(l));
    });
    nav.addEventListener('pointerleave', () => moveTo(active));
    addEventListener('resize', () => moveTo(active));
    (document.fonts?.ready || Promise.resolve()).then(() => moveTo(active));
    moveTo(active);

    let ticking = false;
    const onScroll = () => {
        bar.classList.toggle('is-scrolled', scrollY > 8);
        ticking = false;
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
    onScroll();
}
