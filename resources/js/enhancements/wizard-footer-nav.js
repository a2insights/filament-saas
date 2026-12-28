(function () {
'use strict';

/**
 * Filament Wizard Fixed Footer Navigation
 *
 * When a Filament modal, slide-over, or standalone form renders a Wizard
 * alongside a separate submit footer (e.g. "Gravar", "Gravar e incluir outro",
 * "Cancelar"), this script pins the footer at the bottom and places synchronized
 * "Voltar" and "Avançar" buttons right next to the submit button so users do
 * not confuse "Gravar" with advancing to the next wizard step.
 */

const STYLE_ELEMENT_ID = 'fi-wizard-footer-nav-styles';
const NAV_SLOT_ATTR = 'data-fi-wizard-footer-nav';
const NAV_ACTION_ATTR = 'data-fi-wizard-footer-nav-action';
const STICKY_ACTIONS_ATTR = 'data-fi-wizard-sticky-actions';

const SUBMIT_LABEL_PATTERN = /\b(gravar|salvar|emitir|criar|confirmar)\b/i;

const ARROW_LEFT_ICON_SVG =
    '<svg class="fi-icon fi-size-md" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">' +
    '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />' +
    '</svg>';

const ARROW_RIGHT_ICON_SVG =
    '<svg class="fi-icon fi-size-md fi-wizard-footer-nav-arrow" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">' +
    '<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />' +
    '</svg>';

const SPINNER_ICON_SVG =
    '<svg class="fi-icon fi-size-md fi-wizard-footer-nav-spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true" hidden>' +
    '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
    '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
    '</svg>';

const DEFAULT_PREV_BTN_CLASSES = 'fi-btn fi-size-md fi-color fi-color-gray fi-outlined';
const DEFAULT_NEXT_BTN_CLASSES =
    'fi-btn fi-size-md fi-color fi-color-primary fi-bg-color-600 hover:fi-bg-color-500 dark:fi-bg-color-600 dark:hover:fi-bg-color-500 fi-text-color-0';

/** @type {WeakMap<HTMLElement, { slot: HTMLElement, prevBtn: HTMLButtonElement, nextBtn: HTMLButtonElement, isAdvancing: boolean, effectCleanup: (() => void) | null }>} */
const wizardBindings = new WeakMap();

/** @type {Set<HTMLElement>} */
const trackedWizards = new Set();

let rafId = null;
/** @type {MutationObserver | null} */
let mutationObserver = null;

/**
 * Inject theme-agnostic CSS once so wizard footers stay fixed at the bottom
 * across all Filament themes (light and dark mode).
 */
function ensureStyles() {
    if (typeof document === 'undefined' || !document.head) {
        return;
    }

    if (document.getElementById(STYLE_ELEMENT_ID)) {
        return;
    }

    const style = document.createElement('style');
    style.id = STYLE_ELEMENT_ID;
    style.textContent = `
/* Keep non-slide-over modals scrollable inside their viewport cap when containing a Wizard */
.fi-modal:has(.fi-sc-wizard):not(.fi-modal-slide-over):not(.fi-width-screen) > .fi-modal-window-ctn > .fi-modal-window {
    max-height: calc(100dvh - 2rem);
    overflow-y: auto;
}

/* Pin modal footer at the bottom whenever the modal contains a Wizard */
.fi-modal:has(.fi-sc-wizard) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-footer {
    position: sticky;
    bottom: 0;
    z-index: 20;
    border-top: 1px solid rgb(229 231 235);
    background-color: #ffffff;
    padding-top: 1rem;
    padding-bottom: 1rem;
}

.fi-modal:has(.fi-sc-wizard):not(.fi-modal-slide-over):not(.fi-width-screen) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-footer {
    border-bottom-left-radius: 0.75rem;
    border-bottom-right-radius: 0.75rem;
}

.dark .fi-modal:has(.fi-sc-wizard) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-footer {
    border-top-color: rgb(255 255 255 / 0.1);
    background-color: rgb(17 24 39);
}

/* Also pin the wizard's own footer when a modal has no separate .fi-modal-footer (e.g. Action->steps()) */
.fi-modal:has(.fi-sc-wizard):not(:has(.fi-modal-footer)) > .fi-modal-window-ctn > .fi-modal-window .fi-sc-wizard:not(.fi-contained) > .fi-sc-wizard-footer {
    position: sticky;
    bottom: 0;
    z-index: 20;
    margin: 1.5rem -1.5rem -1.5rem;
    padding: 1rem 1.5rem;
    border-top: 1px solid rgb(229 231 235);
    background-color: #ffffff;
    border-bottom-left-radius: 0.75rem;
    border-bottom-right-radius: 0.75rem;
}

.fi-modal:has(.fi-sc-wizard):not(:has(.fi-modal-footer)) > .fi-modal-window-ctn > .fi-modal-window .fi-sc-wizard.fi-contained > .fi-sc-wizard-footer {
    position: sticky;
    bottom: 0;
    z-index: 20;
    padding-top: 1rem;
    padding-bottom: 1rem;
    border-top: 1px solid rgb(229 231 235);
    background-color: #ffffff;
    border-bottom-left-radius: 0.75rem;
    border-bottom-right-radius: 0.75rem;
}

.dark .fi-modal:has(.fi-sc-wizard):not(:has(.fi-modal-footer)) > .fi-modal-window-ctn > .fi-modal-window .fi-sc-wizard > .fi-sc-wizard-footer {
    border-top-color: rgb(255 255 255 / 0.1);
    background-color: rgb(17 24 39);
}

/* Pin standalone page form actions at the bottom when paired with a Wizard */
.fi-sc-actions[${STICKY_ACTIONS_ATTR}="true"] {
    position: sticky;
    bottom: 0;
    z-index: 20;
    padding: 0.875rem 1rem;
    border-top: 1px solid rgb(229 231 235);
    background-color: #ffffff;
    border-radius: 0.75rem;
    box-shadow: 0 -4px 12px rgb(0 0 0 / 0.06);
}

.dark .fi-sc-actions[${STICKY_ACTIONS_ATTR}="true"] {
    border-top-color: rgb(255 255 255 / 0.1);
    background-color: rgb(17 24 39);
    box-shadow: 0 -4px 12px rgb(0 0 0 / 0.35);
}

.fi-wizard-footer-nav-slot {
    display: contents;
}

.fi-wizard-footer-nav-btn[hidden],
.fi-wizard-footer-nav-btn [hidden] {
    display: none !important;
}

.fi-wizard-footer-nav-spinner {
    animation: fi-wizard-footer-nav-spin 0.8s linear infinite;
}

@keyframes fi-wizard-footer-nav-spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
`;

    document.head.appendChild(style);
}

/**
 * Retrieve the Alpine component data attached to a Filament Wizard root element.
 *
 * @param {HTMLElement} wizardEl
 * @returns {Record<string, any> | null}
 */
function getWizardAlpineData(wizardEl) {
    try {
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            const data = window.Alpine.$data(wizardEl);
            if (data && typeof data === 'object') {
                return data;
            }
        }
    } catch {
        // Alpine may not have initialized the element yet
    }

    return null;
}

/**
 * Locate the wizard's native footer wrappers and buttons.
 *
 * @param {HTMLElement} wizardEl
 */
function getWizardNativeControls(wizardEl) {
    const footer = wizardEl.querySelector(':scope > .fi-sc-wizard-footer');
    if (!footer) {
        return { footer: null, prevWrapper: null, nextWrapper: null, prevBtn: null, nextBtn: null };
    }

    const children = Array.from(footer.children);
    const prevWrapper =
        children.find((el) => (el.getAttribute('x-on:click') || '').includes('goToPreviousStep')) ||
        null;
    const nextWrapper =
        children.find((el) => (el.getAttribute('x-on:click') || '').includes('requestNextStep')) ||
        null;

    return {
        footer,
        prevWrapper,
        nextWrapper,
        prevBtn: prevWrapper ? prevWrapper.querySelector('button') : null,
        nextBtn: nextWrapper ? nextWrapper.querySelector('button') : null,
    };
}

/**
 * Read current step position and control states for a Filament Wizard.
 *
 * @param {HTMLElement} wizardEl
 */
function readWizardState(wizardEl) {
    const alpineData = getWizardAlpineData(wizardEl);
    const controls = getWizardNativeControls(wizardEl);

    let isFirstStep = true;
    let isLastStep = false;

    if (
        alpineData &&
        typeof alpineData.isFirstStep === 'function' &&
        typeof alpineData.isLastStep === 'function' &&
        alpineData.step !== null &&
        alpineData.step !== undefined
    ) {
        try {
            isFirstStep = Boolean(alpineData.isFirstStep());
            isLastStep = Boolean(alpineData.isLastStep());
        } catch {
            // Fall through to DOM fallback
        }
    } else {
        const headerSteps = Array.from(
            wizardEl.querySelectorAll(':scope > .fi-sc-wizard-header > .fi-sc-wizard-header-step'),
        );
        const activeIndex = headerSteps.findIndex((stepEl) =>
            stepEl.classList.contains('fi-active'),
        );

        if (headerSteps.length > 0 && activeIndex !== -1) {
            isFirstStep = activeIndex <= 0;
            isLastStep = activeIndex >= headerSteps.length - 1;
        } else {
            isFirstStep = Boolean(
                controls.prevWrapper && controls.prevWrapper.style.display === 'none',
            );
            isLastStep = Boolean(
                controls.nextWrapper && controls.nextWrapper.classList.contains('fi-hidden'),
            );
        }
    }

    const prevDisabled = Boolean(
        !controls.prevBtn ||
        controls.prevWrapper?.hasAttribute('inert') ||
        controls.prevBtn.disabled ||
        controls.prevBtn.hasAttribute('disabled'),
    );

    const nextLoading = Boolean(
        controls.nextWrapper?.hasAttribute('inert') ||
        controls.nextBtn?.classList.contains('fi-processing') ||
        controls.nextBtn?.hasAttribute('data-loading'),
    );

    const nextDisabled = Boolean(
        !controls.nextBtn ||
        nextLoading ||
        controls.nextBtn.disabled ||
        controls.nextBtn.hasAttribute('disabled'),
    );

    return {
        alpineData,
        controls,
        isFirstStep,
        isLastStep,
        prevDisabled,
        nextDisabled,
        nextLoading,
    };
}

/**
 * Find the submit button inside an actions container.
 *
 * @param {HTMLElement} actionsContainer
 * @returns {HTMLButtonElement | null}
 */
function findSubmitButton(actionsContainer) {
    const directSubmit = actionsContainer.querySelector(
        `button[type="submit"]:not([${NAV_ACTION_ATTR}])`,
    );
    if (directSubmit) {
        return directSubmit;
    }

    const buttons = Array.from(
        actionsContainer.querySelectorAll(`button.fi-btn:not([${NAV_ACTION_ATTR}])`),
    );
    return buttons.find((btn) => SUBMIT_LABEL_PATTERN.test(btn.textContent || '')) || null;
}

/**
 * Locate the footer actions bar paired with a Wizard (modal footer or standalone form actions).
 *
 * @param {HTMLElement} wizardEl
 * @returns {{ actionsContainer: HTMLElement, submitBtn: HTMLButtonElement | null, stickyContainer: HTMLElement | null } | null}
 */
function findFooterTarget(wizardEl) {
    const modalWindow = wizardEl.closest('.fi-modal-window');

    if (modalWindow) {
        const actionsContainer = modalWindow.querySelector(
            ':scope > .fi-modal-footer .fi-modal-footer-actions',
        );

        if (!actionsContainer) {
            return null;
        }

        return {
            actionsContainer,
            submitBtn: findSubmitButton(actionsContainer),
            stickyContainer: null,
        };
    }

    const form = wizardEl.closest('form');
    if (!form) {
        return null;
    }

    const actionBlocks = Array.from(form.querySelectorAll('.fi-sc-actions')).filter(
        (block) => !wizardEl.contains(block),
    );

    for (const block of actionBlocks) {
        const actionsContainer = block.querySelector(':scope > .fi-ac');
        if (!actionsContainer) {
            continue;
        }

        const submitBtn = findSubmitButton(actionsContainer);
        if (submitBtn) {
            return {
                actionsContainer,
                submitBtn,
                stickyContainer: block,
            };
        }
    }

    return null;
}

/**
 * Sanitize Filament button classes cloned from a native wizard action button.
 *
 * @param {HTMLButtonElement | null} sourceBtn
 * @param {string} fallbackClasses
 * @returns {string}
 */
function buildButtonClassName(sourceBtn, fallbackClasses) {
    const raw = (sourceBtn?.className || fallbackClasses)
        .split(/\s+/)
        .filter(
            (cls) =>
                cls &&
                cls !== 'fi-hidden' &&
                cls !== 'fi-processing' &&
                cls !== 'fi-wizard-footer-nav-btn',
        );

    raw.push('fi-wizard-footer-nav-btn');
    return raw.join(' ');
}

/**
 * Create the synchronized Voltar / Avançar button slot for a Wizard.
 *
 * @param {HTMLElement} wizardEl
 */
function createBinding(wizardEl) {
    const controls = getWizardNativeControls(wizardEl);

    const slot = document.createElement('span');
    slot.className = 'fi-wizard-footer-nav-slot';
    slot.setAttribute(NAV_SLOT_ATTR, 'true');

    const prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.className = buildButtonClassName(controls.prevBtn, DEFAULT_PREV_BTN_CLASSES);
    prevBtn.setAttribute(NAV_ACTION_ATTR, 'previous');
    prevBtn.setAttribute('aria-label', 'Voltar para a etapa anterior');
    prevBtn.innerHTML = `${ARROW_LEFT_ICON_SVG}<span>Voltar</span>`;

    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = buildButtonClassName(controls.nextBtn, DEFAULT_NEXT_BTN_CLASSES);
    nextBtn.setAttribute(NAV_ACTION_ATTR, 'next');
    nextBtn.setAttribute('aria-label', 'Avançar para a próxima etapa');
    nextBtn.innerHTML = `<span>Avançar</span>${ARROW_RIGHT_ICON_SVG}${SPINNER_ICON_SVG}`;

    slot.appendChild(prevBtn);
    slot.appendChild(nextBtn);

    const binding = {
        slot,
        prevBtn,
        nextBtn,
        isAdvancing: false,
        effectCleanup: null,
    };

    prevBtn.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();

        if (binding.isAdvancing) {
            return;
        }

        const state = readWizardState(wizardEl);
        if (state.isFirstStep || state.prevDisabled) {
            return;
        }

        if (state.controls.prevBtn?.hasAttribute('wire:click')) {
            state.controls.prevBtn.click();
        } else if (state.alpineData && typeof state.alpineData.goToPreviousStep === 'function') {
            state.alpineData.goToPreviousStep();
        } else if (state.controls.prevBtn) {
            state.controls.prevBtn.click();
        }

        scheduleSync();
    });

    nextBtn.addEventListener('click', async (event) => {
        event.preventDefault();
        event.stopPropagation();

        if (binding.isAdvancing) {
            return;
        }

        const state = readWizardState(wizardEl);
        if (state.isLastStep || state.nextDisabled) {
            return;
        }

        binding.isAdvancing = true;
        updateBindingState(wizardEl, binding);

        try {
            if (state.controls.nextBtn?.hasAttribute('wire:click')) {
                state.controls.nextBtn.click();
            } else if (state.alpineData && typeof state.alpineData.requestNextStep === 'function') {
                await state.alpineData.requestNextStep();
            } else if (state.controls.nextBtn) {
                state.controls.nextBtn.click();
            }
        } finally {
            binding.isAdvancing = false;
            updateBindingState(wizardEl, binding);
            scheduleSync();
        }
    });

    wizardBindings.set(wizardEl, binding);
    trackedWizards.add(wizardEl);

    return binding;
}

/**
 * Synchronize visibility, disabled and loading states of the footer buttons.
 *
 * @param {HTMLElement} wizardEl
 * @param {{ slot: HTMLElement, prevBtn: HTMLButtonElement, nextBtn: HTMLButtonElement, isAdvancing: boolean }} binding
 */
function updateBindingState(wizardEl, binding) {
    const state = readWizardState(wizardEl);

    const desiredPrevClass = buildButtonClassName(state.controls.prevBtn, DEFAULT_PREV_BTN_CLASSES);
    if (binding.prevBtn.className !== desiredPrevClass) {
        binding.prevBtn.className = desiredPrevClass;
    }

    const prevStyle = state.controls.prevBtn?.getAttribute('style') || '';
    if ((binding.prevBtn.getAttribute('style') || '') !== prevStyle) {
        if (prevStyle) {
            binding.prevBtn.setAttribute('style', prevStyle);
        } else {
            binding.prevBtn.removeAttribute('style');
        }
    }

    const desiredNextClass = buildButtonClassName(state.controls.nextBtn, DEFAULT_NEXT_BTN_CLASSES);
    const isProcessing = binding.isAdvancing || state.nextLoading;
    const nextClassWithState = isProcessing
        ? `${desiredNextClass} fi-processing`
        : desiredNextClass;
    if (binding.nextBtn.className !== nextClassWithState) {
        binding.nextBtn.className = nextClassWithState;
    }

    const nextStyle = state.controls.nextBtn?.getAttribute('style') || '';
    if ((binding.nextBtn.getAttribute('style') || '') !== nextStyle) {
        if (nextStyle) {
            binding.nextBtn.setAttribute('style', nextStyle);
        } else {
            binding.nextBtn.removeAttribute('style');
        }
    }

    const shouldHidePrev = state.isFirstStep || !state.controls.prevBtn;
    if (binding.prevBtn.hidden !== shouldHidePrev) {
        binding.prevBtn.hidden = shouldHidePrev;
    }

    const shouldHideNext = state.isLastStep || !state.controls.nextBtn;
    if (binding.nextBtn.hidden !== shouldHideNext) {
        binding.nextBtn.hidden = shouldHideNext;
    }

    const shouldDisablePrev = state.prevDisabled || binding.isAdvancing;
    if (binding.prevBtn.disabled !== shouldDisablePrev) {
        binding.prevBtn.disabled = shouldDisablePrev;
    }

    const shouldDisableNext = state.nextDisabled || binding.isAdvancing;
    if (binding.nextBtn.disabled !== shouldDisableNext) {
        binding.nextBtn.disabled = shouldDisableNext;
    }

    binding.nextBtn.setAttribute('aria-busy', isProcessing ? 'true' : 'false');

    const arrowIcon = binding.nextBtn.querySelector('.fi-wizard-footer-nav-arrow');
    const spinnerIcon = binding.nextBtn.querySelector('.fi-wizard-footer-nav-spinner');
    if (arrowIcon && arrowIcon.hidden !== isProcessing) {
        arrowIcon.hidden = isProcessing;
    }
    if (spinnerIcon && spinnerIcon.hidden !== !isProcessing) {
        spinnerIcon.hidden = !isProcessing;
    }

    mutationObserver?.takeRecords();
}

/**
 * Attach a reactive Alpine effect so step changes update the footer immediately.
 *
 * @param {HTMLElement} wizardEl
 * @param {{ effectCleanup: (() => void) | null }} binding
 */
function ensureAlpineEffect(wizardEl, binding) {
    if (binding.effectCleanup || !window.Alpine || typeof window.Alpine.effect !== 'function') {
        return;
    }

    const alpineData = getWizardAlpineData(wizardEl);
    if (!alpineData || typeof alpineData.isFirstStep !== 'function') {
        return;
    }

    try {
        binding.effectCleanup = window.Alpine.effect(() => {
            // Establish reactive dependency on the active wizard step
            void alpineData.step;
            updateBindingState(wizardEl, binding);
        });
    } catch {
        binding.effectCleanup = null;
    }
}

/**
 * Synchronize a single Wizard element with its footer actions bar.
 *
 * @param {HTMLElement} wizardEl
 */
function syncWizard(wizardEl) {
    const target = findFooterTarget(wizardEl);
    let binding = wizardBindings.get(wizardEl);

    if (!target) {
        if (binding?.slot.isConnected) {
            binding.slot.remove();
        }
        return;
    }

    if (
        target.stickyContainer &&
        target.stickyContainer.getAttribute(STICKY_ACTIONS_ATTR) !== 'true'
    ) {
        target.stickyContainer.setAttribute(STICKY_ACTIONS_ATTR, 'true');
    }

    if (!binding) {
        binding = createBinding(wizardEl);
    }

    // Remove any stale duplicate nav slots left behind in the same footer
    target.actionsContainer
        .querySelectorAll(`:scope > [${NAV_SLOT_ATTR}="true"]`)
        .forEach((node) => {
            if (node !== binding.slot) {
                node.remove();
            }
        });

    if (target.submitBtn) {
        if (target.submitBtn.nextElementSibling !== binding.slot) {
            target.submitBtn.insertAdjacentElement('afterend', binding.slot);
        }
    } else if (target.actionsContainer.firstElementChild !== binding.slot) {
        target.actionsContainer.prepend(binding.slot);
    }

    ensureAlpineEffect(wizardEl, binding);
    updateBindingState(wizardEl, binding);
}

/**
 * Clean up bindings for wizards that have been removed from the DOM.
 */
function cleanupDisconnectedWizards() {
    for (const wizardEl of trackedWizards) {
        if (wizardEl.isConnected) {
            continue;
        }

        const binding = wizardBindings.get(wizardEl);
        if (binding) {
            if (typeof binding.effectCleanup === 'function') {
                try {
                    binding.effectCleanup();
                } catch {
                    // Ignore Alpine cleanup errors on detached nodes
                }
                binding.effectCleanup = null;
            }
            if (binding.slot.isConnected) {
                binding.slot.remove();
            }
        }

        trackedWizards.delete(wizardEl);
    }
}

/**
 * Scan the document and synchronize every mounted Wizard.
 */
function syncAllWizardFooters() {
    ensureStyles();
    cleanupDisconnectedWizards();

    const wizards = document.querySelectorAll('.fi-sc-wizard');
    wizards.forEach((wizardEl) => {
        if (wizardEl instanceof HTMLElement) {
            syncWizard(wizardEl);
        }
    });

    // Discard mutation records caused by our own DOM sync to prevent feedback loops
    // while still reacting whenever Livewire morphing removes or moves our slot.
    mutationObserver?.takeRecords();
}

/**
 * Coalesce sync requests onto the next animation frame.
 */
function scheduleSync() {
    if (rafId !== null) {
        return;
    }

    rafId = window.requestAnimationFrame(() => {
        rafId = null;
        syncAllWizardFooters();
    });
}

/**
 * Initialize observers, Livewire hooks and global window listeners.
 */
function initialize() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    if (window.__filamentWizardFooterNavInitialized) {
        return;
    }
    window.__filamentWizardFooterNavInitialized = true;

    const boot = () => {
        mutationObserver = new MutationObserver(() => {
            if (trackedWizards.size === 0 && !document.querySelector('.fi-sc-wizard')) {
                return;
            }
            scheduleSync();
        });

        mutationObserver.observe(document.body || document.documentElement, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['class', 'style', 'inert', 'disabled'],
        });

        syncAllWizardFooters();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }

    window.addEventListener('next-wizard-step', scheduleSync);
    window.addEventListener('go-to-wizard-step', scheduleSync);
    window.addEventListener('open-modal', scheduleSync);
    document.addEventListener('livewire:navigated', scheduleSync);

    const registerLivewireHooks = () => {
        if (!window.Livewire || typeof window.Livewire.hook !== 'function') {
            return;
        }

        window.Livewire.hook('morph.updated', scheduleSync);
        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                scheduleSync();
            });
        });
    };

    if (window.Livewire) {
        registerLivewireHooks();
    } else {
        document.addEventListener('livewire:init', registerLivewireHooks, { once: true });
    }
}

initialize();

window.FilamentWizardFooterNav = {
    sync: syncAllWizardFooters,
};
})();
