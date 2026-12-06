import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

/**
 * Positions a floating element (select list, menu, calendar) relative to its
 * trigger with `position: fixed`, so it is never clipped by modals or tables.
 * Flips above the trigger when there is not enough room below.
 *
 * @param {import('vue').Ref<HTMLElement|null>} trigger
 * @param {import('vue').Ref<HTMLElement|null>} floating
 * @param {import('vue').Ref<boolean>} open
 * @param {{ matchWidth?: boolean, offset?: number, align?: 'start'|'end', minWidth?: number, maxHeight?: number }} [options]
 */
export function useFloating(trigger, floating, open, options = {}) {
    const { matchWidth = false, offset = 6, align = 'start', minWidth = 0, maxHeight = 320 } = options;
    const style = ref({ position: 'fixed', top: '0px', left: '0px', visibility: 'hidden' });
    const placement = ref('bottom');

    function update() {
        const anchor = trigger.value;
        const panel = floating.value;

        if (!anchor || !panel) {
            return;
        }

        const rect = anchor.getBoundingClientRect();
        const viewportHeight = window.innerHeight;
        const viewportWidth = window.innerWidth;
        const width = matchWidth ? rect.width : Math.max(panel.offsetWidth, minWidth);
        const naturalHeight = Math.min(panel.scrollHeight, maxHeight);
        const spaceBelow = viewportHeight - rect.bottom - offset - 8;
        const spaceAbove = rect.top - offset - 8;
        const flip = naturalHeight > spaceBelow && spaceAbove > spaceBelow;
        const available = Math.max(160, flip ? spaceAbove : spaceBelow);
        const height = Math.min(naturalHeight, available);

        let left = align === 'end' ? rect.right - width : rect.left;
        left = Math.min(Math.max(8, left), Math.max(8, viewportWidth - width - 8));

        placement.value = flip ? 'top' : 'bottom';
        style.value = {
            position: 'fixed',
            left: `${left}px`,
            top: flip ? `${rect.top - offset - height}px` : `${rect.bottom + offset}px`,
            width: matchWidth ? `${rect.width}px` : undefined,
            minWidth: minWidth ? `${minWidth}px` : undefined,
            maxHeight: `${available}px`,
            visibility: 'visible',
        };
    }

    function onWindowChange() {
        update();
    }

    watch(open, async (isOpen) => {
        if (isOpen) {
            style.value = { ...style.value, visibility: 'hidden' };
            await nextTick();
            update();
            window.addEventListener('resize', onWindowChange);
            window.addEventListener('scroll', onWindowChange, true);
        } else {
            window.removeEventListener('resize', onWindowChange);
            window.removeEventListener('scroll', onWindowChange, true);
        }
    });

    onBeforeUnmount(() => {
        window.removeEventListener('resize', onWindowChange);
        window.removeEventListener('scroll', onWindowChange, true);
    });

    return { style, placement, update };
}
