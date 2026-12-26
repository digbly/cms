import '../css/app.css';
import Alpine from 'alpinejs';
import Sortable from 'sortablejs';
import { observeIcons } from './icons';
import { openMediaPicker, registerMediaPicker } from './media-picker';
import { initRichEditors } from './ckeditor';

const THEME_STORAGE_KEY = 'admin-theme';
const ALLOWED_THEMES = ['light', 'dark', 'system'];

function storedTheme() {
    try {
        const value = window.localStorage.getItem(THEME_STORAGE_KEY);

        return ALLOWED_THEMES.includes(value) ? value : 'system';
    } catch {
        return 'system';
    }
}

function systemPrefersDark() {
    return (
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-color-scheme: dark)').matches
    );
}

function resolveTheme(theme) {
    if (theme === 'system') {
        return systemPrefersDark() ? 'dark' : 'light';
    }

    return theme;
}

function applyTheme(theme) {
    const resolved = resolveTheme(theme);
    const root = document.documentElement;

    root.classList.toggle('dark', resolved === 'dark');
    root.style.colorScheme = resolved;

    return resolved;
}

function persistTheme(theme) {
    try {
        window.localStorage.setItem(THEME_STORAGE_KEY, theme);
    } catch {
        // Storage may be unavailable (private mode, disabled cookies).
    }
}

function announceTheme() {
    const theme = storedTheme();
    const resolved = applyTheme(theme);

    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme, resolved } }));
}

window.Alpine = Alpine;
window.Sortable = Sortable;
window.openMediaPicker = openMediaPicker;

Alpine.data('themeToggle', () => ({
    open: false,
    theme: storedTheme(),
    resolved: resolveTheme(storedTheme()),

    init() {
        this.resolved = applyTheme(this.theme);

        window.addEventListener('theme-changed', (event) => {
            this.theme = event.detail.theme;
            this.resolved = event.detail.resolved;
        });
    },

    setTheme(value) {
        persistTheme(value);
        this.theme = value;
        this.resolved = applyTheme(value);
        this.open = false;
    },
}));

Alpine.data('adminShell', () => ({
    collapsed: (() => {
        try {
            return window.localStorage.getItem('admin-sidebar-collapsed') === '1';
        } catch {
            return false;
        }
    })(),
    mobileOpen: false,

    init() {
        this.$watch('collapsed', (value) => {
            try {
                window.localStorage.setItem('admin-sidebar-collapsed', value ? '1' : '0');
            } catch {
                // Ignore storage failures.
            }
        });
    },

    toggleCollapsed() {
        this.collapsed = !this.collapsed;
    },
}));

registerMediaPicker(Alpine);

applyTheme(storedTheme());

if (typeof window.matchMedia === 'function') {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (storedTheme() === 'system') {
            announceTheme();
        }
    });
}

window.addEventListener('storage', (event) => {
    if (event.key === THEME_STORAGE_KEY) {
        announceTheme();
    }
});

const boot = () => {
    // Convert icon placeholders before Alpine boots so its directives
    // attach to the final SVG nodes rather than the placeholder elements
    // Lucide replaces. Icon placeholders must sit inside stable wrappers
    // (never be x-if/x-for roots or carry Alpine directives themselves).
    observeIcons();

    Alpine.start();

    initRichEditors();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
