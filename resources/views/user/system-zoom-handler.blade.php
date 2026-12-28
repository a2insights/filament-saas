<script>
    (function () {
        const persistedZoom = localStorage.getItem('app-system-zoom-percent');
        const zoomValue = persistedZoom ? JSON.parse(persistedZoom) : 100;

        document.documentElement.style.fontSize = zoomValue + '%';
        document.documentElement.style.visibility = 'hidden';

        window.addEventListener('DOMContentLoaded', () => {
            document.documentElement.style.visibility = '';
        });
    })();
</script>

<div
    x-data="{
        zoomPercentage: $persist(100).as('app-system-zoom-percent'),
        infolistFontSize: $persist(@js(auth()->user()?->preferences?->infolist_font_size ?? 100)).as('app-infolist-font-size-percent'),
        infolistFontTimer: null,
        applyZoom() {
            document.documentElement.style.fontSize = this.zoomPercentage + '%';
            this.scheduleInfolistFontSize();
        },
        applyInfolistFontSize() {
            const scale = Number(this.infolistFontSize || 100) / 100;
            const elements = [];
            const excluded = new Set();

            // Elements rendered by Alpine's x-for / x-if (and their descendants) depend on the
            // template scope. Mutating their attributes makes Livewire's morph re-initialize them
            // outside that scope (e.g. 'column is not defined' in Filament's column manager).
            const excludeTree = node => {
                if (!(node instanceof Element) || excluded.has(node)) return;
                excluded.add(node);
                node.querySelectorAll('*').forEach(child => excluded.add(child));
            };

            document.querySelectorAll('.infolist-font-scale').forEach(root => {
                root.querySelectorAll('template').forEach(template => {
                    excluded.add(template);
                    const lookup = template._x_lookup;
                    if (lookup instanceof Map) {
                        lookup.forEach(excludeTree);
                    } else if (lookup && typeof lookup === 'object') {
                        Object.values(lookup).forEach(excludeTree);
                    }
                    excludeTree(template._x_currentIfEl);
                });

                root.querySelectorAll('.fi-dropdown-panel, .fi-ta-col-manager, .fi-fo-date-time-picker-panel, .fi-modal, [wire\\:ignore]').forEach(excludeTree);

                [root, ...root.querySelectorAll('*')].forEach(element => {
                    if (!excluded.has(element) && !['SCRIPT', 'STYLE'].includes(element.tagName)) {
                        elements.push(element);
                    }
                });
            });

            elements.forEach(element => {
                if (!element.dataset.infolistOriginalFontSize) {
                    element.dataset.infolistOriginalFontSize = element.style.fontSize || '__empty__';
                }

                const original = element.dataset.infolistOriginalFontSize;
                element.style.fontSize = original === '__empty__' ? '' : original;
            });

            const sizes = elements.map(element => Number.parseFloat(getComputedStyle(element).fontSize));

            elements.forEach((element, index) => {
                if (Number.isFinite(sizes[index])) {
                    element.style.fontSize = `${sizes[index] * scale}px`;
                }
            });
        },
        scheduleInfolistFontSize() {
            clearTimeout(this.infolistFontTimer);
            this.infolistFontTimer = setTimeout(() => this.applyInfolistFontSize(), 0);
        },
        updateTheme(theme) {
            let link = document.getElementById('neobrutalism-theme-link');
            if (theme === 'neobrutalism') {
                if (!link && this.neobrutalismUrl) {
                    link = document.createElement('link');
                    link.id = 'neobrutalism-theme-link';
                    link.rel = 'stylesheet';
                    link.href = this.neobrutalismUrl;
                    document.head.appendChild(link);
                }
            } else if (link) {
                link.remove();
            }
        }
    }"
    x-init="
        applyZoom();
        applyInfolistFontSize();
        new MutationObserver(() => scheduleInfolistFontSize()).observe(document.body, {
            childList: true,
            subtree: true,
        });
    "
    @update-zoom.window="
        zoomPercentage = $event.detail.zoom;
        applyZoom();
    "
    @update-infolist-font-size.window="
        infolistFontSize = $event.detail.size;
        applyInfolistFontSize();
    "
    @update-theme.window="updateTheme($event.detail.theme)"
></div>

<style>
    html {
        scroll-behavior: smooth;
    }

    .fi-sidebar-nav {
        flex: 1 1 0%;
        overflow-y: auto !important;
        max-height: 100vh;
    }

    body {
        min-height: 100vh;
    }

    .user-preferences-modal .fi-modal-footer {
        z-index: 100 !important;
        position: relative;
    }

    .user-preferences-modal .noUi-handle,
    .user-preferences-modal .noUi-pips,
    .user-preferences-modal .noUi-tooltip {
        z-index: 1 !important;
    }
</style>
