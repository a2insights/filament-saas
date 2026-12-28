(function () {
'use strict';

/**
 * Filament Table Filters Collapsible State Persistence
 *
 * Persists the open/closed state of collapsible table filters per module/resource,
 * using both localStorage (for instant zero-latency caching) and the backend
 * UserPreferences model via `/user-preferences/update`.
 */

const STORAGE_PREFIX = 'fi_table_filters_';

function registerTableFilterPreference(Alpine) {
    if (!Alpine || Alpine.__tableFilterPreferenceRegistered) {
        return;
    }

    Alpine.__tableFilterPreferenceRegistered = true;

    Alpine.directive('table-filter-preference', (el, { expression }, { cleanup }) => {
        const moduleKey = el.dataset.filterModule || expression || 'default';
        const serverDefault = el.dataset.filterOpen === 'true';

        // Alpine.$data gives access to the component's data (filamentTable)
        const data = Alpine.$data(el);
        if (!data || typeof data.areFiltersOpen === 'undefined') {
            return;
        }

        // Check local storage for quick restore, fallback to server preference
        let shouldBeOpen = serverDefault;
        try {
            const stored = localStorage.getItem(STORAGE_PREFIX + moduleKey);
            if (stored !== null) {
                shouldBeOpen = stored === '1';
            }
        } catch {
            // Ignore storage errors
        }

        // Apply initial state
        data.areFiltersOpen = shouldBeOpen;

        // Watch for user toggles
        let isSyncing = false;
        const unwatch = Alpine.watch(
            () => data.areFiltersOpen,
            (isOpen) => {
                if (isSyncing) return;
                isSyncing = true;

                try {
                    localStorage.setItem(STORAGE_PREFIX + moduleKey, isOpen ? '1' : '0');
                } catch {
                    // Ignore storage errors
                }

                // Sync with server UserPreferences
                const csrfToken =
                    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                    document.querySelector('input[name="_token"]')?.value ||
                    '';

                fetch('/user-preferences/update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        toggle_table_filter: moduleKey,
                        is_open: Boolean(isOpen),
                    }),
                })
                    .catch(() => {})
                    .finally(() => {
                        isSyncing = false;
                    });
            },
        );

        cleanup(() => unwatch());
    });
}

if (window.Alpine) {
    registerTableFilterPreference(window.Alpine);
} else {
    document.addEventListener('alpine:init', () => {
        registerTableFilterPreference(window.Alpine);
    });
}
})();
