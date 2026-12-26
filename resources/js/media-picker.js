import { refreshIcons } from './icons';

/**
 * Storefront for the shared admin media picker.
 *
 * Any button can call `window.openMediaPicker(item => ...)`. The modal lives
 * in the admin layout and is driven by the `mediaPicker` Alpine component.
 */
export function openMediaPicker(onSelect) {
    window.dispatchEvent(
        new CustomEvent('open-media-picker', {
            detail: { onSelect },
        })
    );
}

export function registerMediaPicker(Alpine) {
    Alpine.data('mediaPicker', () => ({
        open: false,
        loading: false,
        items: [],
        meta: null,
        search: '',
        page: 1,
        callback: null,
        error: null,
        requestId: 0,

        get listUrl() {
            return this.$el.dataset.listUrl ?? '/admin/media/list';
        },

        openPicker(detail = {}) {
            this.callback = typeof detail.onSelect === 'function' ? detail.onSelect : null;
            this.open = true;
            this.page = 1;
            this.search = '';
            this.items = [];
            this.error = null;
            this.load();
        },

        close() {
            this.open = false;
            this.callback = null;
            // Invalidate any in-flight request so a late response cannot
            // repopulate the picker after it has been closed.
            this.requestId += 1;
            this.loading = false;
        },

        async load() {
            const requestId = ++this.requestId;

            this.loading = true;
            this.error = null;

            try {
                const params = new URLSearchParams({
                    type: 'image',
                    page: String(this.page),
                    per_page: '24',
                });

                if (this.search.trim() !== '') {
                    params.set('search', this.search.trim());
                }

                const response = await fetch(`${this.listUrl}?${params.toString()}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const payload = await response.json();

                if (requestId !== this.requestId) {
                    return;
                }

                this.items = payload.data ?? [];
                this.meta = payload.meta ?? null;

                await this.$nextTick();
                refreshIcons();
            } catch (error) {
                if (requestId !== this.requestId) {
                    return;
                }

                console.error('Failed to load media.', error);
                this.items = [];
                this.meta = null;
                this.error = 'Failed to load media.';
            } finally {
                if (requestId === this.requestId) {
                    this.loading = false;
                }
            }
        },

        searchNow() {
            this.page = 1;
            this.load();
        },

        go(page) {
            if (!this.meta || page < 1 || page > this.meta.last_page || page === this.page) {
                return;
            }

            this.page = page;
            this.load();
        },

        select(item) {
            if (this.callback) {
                this.callback(item);
            }

            this.close();
        },
    }));
}
