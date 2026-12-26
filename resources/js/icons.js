import {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    BadgeCheck,
    BookOpen,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    ChevronsRight,
    Circle,
    Copy,
    ExternalLink,
    Eye,
    EyeOff,
    FileText,
    FolderOpen,
    FolderTree,
    Globe,
    GripVertical,
    Image,
    ImageOff,
    ImagePlus,
    Images,
    Info,
    KeyRound,
    Languages,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    Loader2,
    Lock,
    LogOut,
    Mail,
    MailCheck,
    Menu,
    MessageSquare,
    Monitor,
    Moon,
    Newspaper,
    Palette,
    PanelLeft,
    Pencil,
    Plus,
    RefreshCw,
    RotateCcw,
    RotateCw,
    Save,
    Search,
    Send,
    Settings,
    Share2,
    ShieldAlert,
    Smartphone,
    Sparkles,
    Sun,
    Tablet,
    Trash2,
    UploadCloud,
    User,
    UserPlus,
    UserRound,
    Users,
    X,
    XCircle,
    createIcons,
} from 'lucide';

/**
 * The icons bundled into the admin/auth front end.
 *
 * Importing each icon by name (instead of the whole `lucide` barrel) lets Vite
 * tree-shake the unused set; only these icons are shipped to the browser.
 * Add new `data-lucide="kebab-case"` icons here when a view needs one.
 */
export const ICONS = {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    BadgeCheck,
    BookOpen,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    ChevronsRight,
    Circle,
    Copy,
    ExternalLink,
    Eye,
    EyeOff,
    FileText,
    FolderOpen,
    FolderTree,
    Globe,
    GripVertical,
    Image,
    ImageOff,
    ImagePlus,
    Images,
    Info,
    KeyRound,
    Languages,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    Loader2,
    Lock,
    LogOut,
    Mail,
    MailCheck,
    Menu,
    MessageSquare,
    Monitor,
    Moon,
    Newspaper,
    Palette,
    PanelLeft,
    Pencil,
    Plus,
    RefreshCw,
    RotateCcw,
    RotateCw,
    Save,
    Search,
    Send,
    Settings,
    Share2,
    ShieldAlert,
    Smartphone,
    Sparkles,
    Sun,
    Tablet,
    Trash2,
    UploadCloud,
    User,
    UserPlus,
    UserRound,
    Users,
    X,
    XCircle,
};

const PLACEHOLDER_SELECTOR = 'i[data-lucide], span[data-lucide]';

/**
 * Match Lucide's kebab-case to PascalCase lookup (e.g. `check-circle-2` →
 * `CheckCircle2`).
 */
function toPascalCase(name) {
    return name.replace(/(^|-)([a-z0-9])/g, (_, __, character) => character.toUpperCase());
}

/**
 * Replace every icon placeholder with its inline SVG.
 *
 * Unknown icon names fall back to a plain circle instead of logging a warning
 * and leaving a stray placeholder. Lucide leaves `data-lucide` on generated
 * SVGs, so the marker is stripped after each pass to keep Alpine's reactive
 * bindings on the final SVG nodes.
 *
 * Keep icon placeholders inside a stable wrapper: never use `<i data-lucide>`
 * as the root of an `x-if`/`x-for` template or put Alpine directives directly
 * on it, because the placeholder node is replaced by the rendered `<svg>`.
 */
export function refreshIcons() {
    const placeholders = Array.from(document.querySelectorAll(PLACEHOLDER_SELECTOR));

    if (placeholders.length === 0) {
        return;
    }

    placeholders.forEach((placeholder) => {
        const name = placeholder.getAttribute('data-lucide');

        if (name && !ICONS[toPascalCase(name)]) {
            placeholder.setAttribute('data-lucide', 'circle');
        }
    });

    createIcons({ icons: ICONS });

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
