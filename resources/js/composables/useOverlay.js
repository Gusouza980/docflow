import { nextTick, onBeforeUnmount, watch } from 'vue';

let lockCount = 0;
let previousOverflow = '';

function lockScroll() {
    if (lockCount === 0) {
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
    }

    lockCount += 1;
}

function unlockScroll() {
    lockCount = Math.max(0, lockCount - 1);

    if (lockCount === 0) {
        document.body.style.overflow = previousOverflow;
    }
}

const FOCUSABLE = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

/**
 * Shared behaviour for modal-like surfaces: Esc to close, focus trap,
 * focus restore and body scroll lock. Active only while `options.open()` is true,
 * so components that stay mounted (`:open="flag"`) do not lock the page.
 *
 * @param {import('vue').Ref<HTMLElement|null>} panel
 * @param {() => void} close
 * @param {{ open?: () => boolean, closeOnEscape?: boolean }} [options]
 */
export function useOverlay(panel, close, options = {}) {
    const isOpen = options.open ?? (() => true);
    let previouslyFocused = null;
    let active = false;

    function onKeydown(event) {
        if (event.key === 'Escape' && options.closeOnEscape !== false) {
            // Popovers (selects, menus) handle Esc first and mark the event.
            if (event.defaultPrevented) {
                return;
            }

            event.stopPropagation();
            close();

            return;
        }

        if (event.key !== 'Tab' || !panel.value) {
            return;
        }

        const items = [...panel.value.querySelectorAll(FOCUSABLE)].filter((element) => element.offsetParent !== null);

        if (items.length === 0) {
            event.preventDefault();
            panel.value.focus();

            return;
        }

        const first = items[0];
        const last = items[items.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function activate() {
        if (active) {
            return;
        }

        active = true;
        previouslyFocused = document.activeElement;
        lockScroll();
        document.addEventListener('keydown', onKeydown);

        nextTick(() => {
            const target = panel.value?.querySelector('[autofocus], [data-autofocus]')
                ?? panel.value?.querySelector('input:not([type="hidden"]), textarea, select');

            (target ?? panel.value)?.focus({ preventScroll: true });
        });
    }

    function deactivate() {
        if (!active) {
            return;
        }

        active = false;
        document.removeEventListener('keydown', onKeydown);
        unlockScroll();
        previouslyFocused?.focus?.({ preventScroll: true });
    }

    watch(isOpen, (open) => (open ? activate() : deactivate()), { immediate: true });
    onBeforeUnmount(deactivate);
}
