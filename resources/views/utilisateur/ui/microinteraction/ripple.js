export function initRipple(root = document) {
    root.querySelectorAll('[data-u-ripple]').forEach((btn) => {
        btn.addEventListener('pointerdown', (e) => {
            const r = btn.getBoundingClientRect();
            const size = Math.max(r.width, r.height);
            const wave = document.createElement('span');
            wave.className = 'u-ripple';
            wave.style.width = wave.style.height = `${size}px`;
            wave.style.left = `${e.clientX - r.left - size / 2}px`;
            wave.style.top = `${e.clientY - r.top - size / 2}px`;
            btn.appendChild(wave);
            setTimeout(() => wave.remove(), 620);
        });
    });
}
