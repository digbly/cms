import { createIcons, icons } from 'lucide';

const PLACEHOLDER_SELECTOR = 'i[data-lucide], span[data-lucide]';

/**
 * Replace every icon placeholder with its inline SVG.
 *
 * Lucide leaves `data-lucide` on the generated `<svg>`, which would make the
 * next scan treat rendered icons as placeholders again. We strip the marker
 * from rendered SVGs right after each pass, so only real placeholders are ever
 * processed and Alpine's bindings on the generated SVG stay put.
 */
export function refreshIcons() {
    if (!document.querySelector(PLACEHOLDER_SELECTOR)) {
        return;
    }

    createIcons({ icons });

    document.querySelectorAll('svg[data-lucide]').forEach((svg) => {
        svg.removeAttribute('data-lucide');
    });
}

/**
 * Render icons once and keep watching for icons inserted by Alpine or fetch
 * driven UI (menus, media picker, widgets, ...).
 */
export function observeIcons() {
    refreshIcons();

    let scheduled = false;

    const observer = new MutationObserver(() => {
        if (scheduled) {
            return;
        }

        scheduled = true;

        requestAnimationFrame(() => {
            scheduled = false;
            refreshIcons();
        });
    });

    observer.observe(document.body, { childList: true, subtree: true });
}
