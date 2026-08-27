// ============================================================
// Runtime Lucide bersama (public + admin).
// - Registry di-generate dari resources/icons/icons.json (tree-shakeable).
// - Sanitizer: nama ikon tak dikenal diganti fallback SEBELUM render
//   → mencegah error "icon name was not found in the provided icons object".
// ============================================================

import { createIcons, icons, names, FALLBACK_ICON } from './lucide-icons.generated';

const allowed = new Set(names);

// Ganti data-lucide yang tidak ada di whitelist dengan ikon fallback.
const sanitize = (root = document) => {
    root.querySelectorAll('[data-lucide]').forEach((el) => {
        const name = el.getAttribute('data-lucide');
        if (name && !allowed.has(name)) {
            el.setAttribute('data-lucide', FALLBACK_ICON);
        }
    });
};

const render = (opts = {}) => {
    sanitize();
    return createIcons({ icons, ...opts });
};

// API global yang kompatibel dengan pemakaian lama: window.lucide.createIcons()
window.lucide = { createIcons: render };

// Ikon yang MASUK DOM setelah render pertama — klon Alpine (x-for/x-if) dan
// markup yang disisipkan JS — tetap berupa <i data-lucide> dan tak akan pernah
// jadi SVG. Observer ini merender ulang saat itu terjadi, jadi tidak ada
// pemanggilan createIcons() manual yang tercecer di tiap view.
//
// createIcons() menyalin data-lucide ke <svg> hasilnya, sehingga memanggilnya
// ulang tanpa syarat akan menggantikan SVG yang sudah jadi — berulang tanpa
// henti. Karena itu render ulang HANYA saat masih ada elemen non-SVG.
const hasPendingIcons = () => document.querySelector('[data-lucide]:not(svg)') !== null;

const watchForNewIcons = () => {
    let queued = false;

    new MutationObserver(() => {
        if (queued || !hasPendingIcons()) {
            return;
        }

        queued = true;
        queueMicrotask(() => {
            queued = false;
            render();
        });
    }).observe(document.body, { childList: true, subtree: true });
};

const start = () => {
    render();
    watchForNewIcons();
};

if (document.readyState !== 'loading') {
    start();
} else {
    document.addEventListener('DOMContentLoaded', start);
}

export { render as createIcons, icons };
