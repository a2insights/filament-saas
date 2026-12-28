(function () {
'use strict';

/**
 * Filament Table Navigation Highlight
 *
 * Persists the last visited record for table listings in sessionStorage,
 * providing visual feedback and smooth scroll when returning from view/edit routes.
 */

const STORAGE_KEY = 'filament_table_navigation_highlight_v1';
const HIGHLIGHT_CLASS = 'fi-nav-highlighted-row';
const TTL_MS = 60 * 60 * 1000; // 1 hour

/**
 * Retrieve the parsed highlights map from sessionStorage.
 * @returns {Record<string, { recordKey: string, timestamp: number, needsScroll: boolean }>}
 */
function getStorageData() {
    try {
        const raw = sessionStorage.getItem(STORAGE_KEY);
        if (!raw) return {};
        const parsed = JSON.parse(raw);
        return typeof parsed === 'object' && parsed !== null ? parsed : {};
    } catch {
        return {};
    }
}

/**
 * Persist the highlights map to sessionStorage.
 * @param {Record<string, unknown>} data
 */
function saveStorageData(data) {
    try {
        sessionStorage.setItem(STORAGE_KEY, JSON.stringify(data));
    } catch {
        // Handle storage quota exceeded or disabled cookies
    }
}

/**
 * Normalize a pathname by stripping query params, hashes and trailing slashes.
 * @param {string} pathname
 * @returns {string}
 */
function normalizePath(pathname) {
    if (!pathname) return '/';
    const clean = pathname.split('?')[0].split('#')[0].replace(/\/+$/, '');
    return clean || '/';
}

/**
 * Remember a visited record for a given table list path.
 * @param {string} tablePath
 * @param {string} recordKey
 * @param {{ needsScroll?: boolean }} [options]
 */
function rememberTableRecord(tablePath, recordKey, options = {}) {
    if (!tablePath || !recordKey) return;

    const normalized = normalizePath(tablePath);
    const store = getStorageData();

    store[normalized] = {
        recordKey: String(recordKey),
        timestamp: Date.now(),
        needsScroll: options.needsScroll !== false,
    };

    saveStorageData(store);
}

/**
 * Retrieve active highlight info for a table path if still valid.
 * @param {string} tablePath
 * @returns {{ recordKey: string, timestamp: number, needsScroll: boolean } | null}
 */
function getActiveHighlight(tablePath) {
    const normalized = normalizePath(tablePath);
    const store = getStorageData();
    const item = store[normalized];

    if (!item || !item.recordKey) {
        return null;
    }

    if (Date.now() - item.timestamp > TTL_MS) {
        delete store[normalized];
        saveStorageData(store);
        return null;
    }

    return item;
}

/**
 * Mark that scroll was already performed for this entry to prevent repeated scrolling.
 * @param {string} tablePath
 */
function markScrollHandled(tablePath) {
    const normalized = normalizePath(tablePath);
    const store = getStorageData();
    if (store[normalized]) {
        store[normalized].needsScroll = false;
        saveStorageData(store);
    }
}

/**
 * Extract recordKey from a DOM element inside a table row.
 * @param {HTMLElement} row
 * @returns {string|null}
 */
function extractRecordKeyFromRow(row) {
    if (!row) return null;

    // 1. Explicit data attribute
    if (row.dataset && row.dataset.recordKey) {
        return row.dataset.recordKey;
    }

    // 2. From wire:key (e.g. "uuid.table.records.123")
    const wireKey = row.getAttribute('wire:key');
    if (wireKey) {
        const match = wireKey.match(/\.records\.([^.]+)(?:\.|$)/);
        if (match && match[1]) {
            return match[1];
        }
    }

    // 3. From record checkbox value
    const checkbox = row.querySelector('input.fi-ta-record-checkbox');
    if (checkbox && checkbox.value) {
        return checkbox.value;
    }

    return null;
}

/**
 * Find the row element matching the recordKey in the current document.
 * @param {string} recordKey
 * @returns {HTMLElement|null}
 */
function findRowByRecordKey(recordKey) {
    if (!recordKey) return null;
    const strKey = String(recordKey);

    // 1. Exact data attribute
    const dataAttrRow = document.querySelector(`[data-record-key="${CSS.escape(strKey)}"]`);
    if (dataAttrRow) {
        return dataAttrRow.closest('tr.fi-ta-row, .fi-ta-record') || dataAttrRow;
    }

    // 2. Exact match in wire:key
    const candidates = document.querySelectorAll('tr[wire\\:key], .fi-ta-record[wire\\:key]');
    for (const el of candidates) {
        const wireKey = el.getAttribute('wire:key') || '';
        if (wireKey.endsWith(`.records.${strKey}`) || wireKey.includes(`.records.${strKey}.`)) {
            return el;
        }
    }

    // 3. Selection checkbox value
    try {
        const checkbox = document.querySelector(
            `input.fi-ta-record-checkbox[value="${CSS.escape(strKey)}"]`,
        );
        if (checkbox) {
            return checkbox.closest('tr.fi-ta-row, .fi-ta-record');
        }
    } catch {
        // Ignore CSS selector escape error on non-standard strings
    }

    return null;
}

/**
 * Check if element is reasonably visible in the viewport.
 * @param {HTMLElement} el
 * @returns {boolean}
 */
function isElementInViewport(el) {
    const rect = el.getBoundingClientRect();
    const windowHeight = window.innerHeight || document.documentElement.clientHeight;
    const windowWidth = window.innerWidth || document.documentElement.clientWidth;

    const topBuffer = 70;
    const bottomBuffer = 30;

    return (
        rect.top >= topBuffer &&
        rect.bottom <= windowHeight - bottomBuffer &&
        rect.left >= 0 &&
        rect.right <= windowWidth
    );
}

/**
 * Apply highlight styling and auto-scroll to the row for the current table path.
 */
function applyTableHighlight() {
    const currentPath = normalizePath(window.location.pathname);
    const active = getActiveHighlight(currentPath);

    if (!active || !active.recordKey) {
        return;
    }

    const row = findRowByRecordKey(active.recordKey);
    if (!row) {
        return;
    }

    // Remove highlight from any other rows
    document.querySelectorAll(`.${HIGHLIGHT_CLASS}`).forEach((el) => {
        if (el !== row) {
            el.classList.remove(HIGHLIGHT_CLASS);
        }
    });

    if (!row.classList.contains(HIGHLIGHT_CLASS)) {
        row.classList.add(HIGHLIGHT_CLASS);
    }

    // Perform smooth auto-scroll if this highlight is fresh
    if (active.needsScroll) {
        markScrollHandled(currentPath);
        setTimeout(() => {
            if (!isElementInViewport(row)) {
                row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }, 120);
    }
}

/**
 * Inspect the current route.
 * - If on a View / Edit / Resource Detail route, remember this record for the parent table path.
 * - If on a Table List route, apply the highlight.
 */
function processCurrentRoute() {
    const currentPath = normalizePath(window.location.pathname);

    // Pattern 1: .../resource/{id}/edit or .../resource/{id}/view
    const editViewMatch = currentPath.match(/^(.*)\/([^/]+)\/(edit|view)$/i);
    if (editViewMatch) {
        const parentTablePath = editViewMatch[1];
        const recordKey = editViewMatch[2];
        rememberTableRecord(parentTablePath, recordKey, { needsScroll: true });
        return;
    }

    // Pattern 2: .../resource/{id}
    const directViewMatch = currentPath.match(/^(.*)\/([^/]+)$/i);
    if (directViewMatch) {
        const parentTablePath = directViewMatch[1];
        const lastSegment = directViewMatch[2];
        const reservedSegments = [
            'create',
            'edit',
            'view',
            'login',
            'register',
            'dashboard',
            'settings',
            'password-reset',
            'auth',
        ];
        if (!reservedSegments.includes(lastSegment.toLowerCase())) {
            rememberTableRecord(parentTablePath, lastSegment, { needsScroll: true });
        }
    }

    // Attempt highlight on current table list
    applyTableHighlight();
}

/**
 * Setup click delegation to capture row and action clicks.
 */
function setupTableClickListener() {
    document.addEventListener(
        'click',
        (event) => {
            const row = event.target.closest('tr.fi-ta-row, .fi-ta-record');
            if (!row) return;

            const recordKey = extractRecordKeyFromRow(row);
            if (!recordKey) return;

            const currentPath = normalizePath(window.location.pathname);

            // Check if click was on a link
            const link = event.target.closest('a[href]');
            if (link) {
                const href = link.getAttribute('href');
                if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                    rememberTableRecord(currentPath, recordKey, { needsScroll: true });
                    return;
                }
            }

            // Check if row is clickable or an action trigger
            const actionBtn = event.target.closest('button, .fi-action');
            if (actionBtn || row.classList.contains('fi-clickable')) {
                rememberTableRecord(currentPath, recordKey, { needsScroll: true });
            }
        },
        { capture: true, passive: true },
    );
}

/**
 * Initialize listeners for Livewire 3 and browser navigation lifecycle.
 */
function initialize() {
    setupTableClickListener();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            processCurrentRoute();
            setTimeout(applyTableHighlight, 100);
        });
    } else {
        processCurrentRoute();
        setTimeout(applyTableHighlight, 100);
    }

    // Livewire 3 SPA navigation
    document.addEventListener('livewire:navigated', () => {
        processCurrentRoute();
        setTimeout(applyTableHighlight, 100);
    });

    // Back-forward cache and history traversal
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            processCurrentRoute();
            setTimeout(applyTableHighlight, 100);
        }
    });

    window.addEventListener('popstate', () => {
        processCurrentRoute();
        setTimeout(applyTableHighlight, 100);
    });

    // Livewire morphing hooks (pagination, search, filter updates)
    const registerLivewireHooks = () => {
        if (!window.Livewire) return;

        window.Livewire.hook('morph.updated', () => {
            setTimeout(applyTableHighlight, 50);
        });

        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                setTimeout(applyTableHighlight, 50);
            });
        });
    };

    if (window.Livewire) {
        registerLivewireHooks();
    } else {
        document.addEventListener('livewire:init', registerLivewireHooks, { once: true });
    }
}

// Start tracking immediately
initialize();

// Expose debug API to window
window.FilamentTableHighlight = {
    remember: rememberTableRecord,
    getHighlights: getStorageData,
    apply: applyTableHighlight,
    clear: () => sessionStorage.removeItem(STORAGE_KEY),
};
})();
