(function () {
'use strict';

function resolveOpenedModal(modalId, doc) {
    if (!modalId || typeof modalId !== 'string') {
        return null;
    }

    const byId = doc.getElementById(modalId);
    if (byId) {
        return byId;
    }

    const escaped =
        typeof CSS !== 'undefined' && typeof CSS.escape === 'function'
            ? CSS.escape(modalId)
            : modalId.replace(/"/g, '\\"');

    return doc.querySelector(`[data-fi-modal-id="${escaped}"]`);
}

function isPanelVisible(panel, win) {
    if (panel.style.display === 'block') {
        return true;
    }

    if (panel.style.display === 'none' || panel.hasAttribute('x-cloak')) {
        return false;
    }

    if (win && typeof win.getComputedStyle === 'function') {
        return win.getComputedStyle(panel).display !== 'none';
    }

    return false;
}

function closeOpenFilamentDropdowns(
    openedModalId = null,
    doc = typeof document !== 'undefined' ? document : null,
    win = typeof window !== 'undefined' ? window : null,
) {
    if (!doc) {
        return;
    }

    const openedModal = resolveOpenedModal(openedModalId, doc);

    doc.querySelectorAll('.fi-dropdown-panel:not([role="listbox"])').forEach((panel) => {
        if (openedModal && openedModal.contains(panel)) {
            return;
        }

        if (!isPanelVisible(panel, win)) {
            return;
        }

        const dropdown = panel.closest('.fi-dropdown');
        const alpineData =
            dropdown && win?.Alpine && typeof win.Alpine.$data === 'function'
                ? win.Alpine.$data(dropdown)
                : null;

        if (typeof alpineData?.close === 'function') {
            alpineData.close();
        } else if (typeof panel.close === 'function') {
            panel.close();
        } else {
            panel.style.display = 'none';
        }
    });
}

function registerFilamentDropdownModalClose(
    win = typeof window !== 'undefined' ? window : null,
    doc = typeof document !== 'undefined' ? document : null,
) {
    if (!win || !doc || win.__filamentDropdownModalCloseInitialized) {
        return;
    }

    win.__filamentDropdownModalCloseInitialized = true;

    const handleModalOpen = (event) => {
        closeOpenFilamentDropdowns(event?.detail?.id ?? null, doc, win);
    };

    win.addEventListener('open-modal', handleModalOpen);
    doc.addEventListener('x-modal-opened', handleModalOpen);
}

registerFilamentDropdownModalClose();
})();
