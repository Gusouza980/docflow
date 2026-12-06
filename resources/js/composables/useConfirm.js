import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const state = reactive({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Confirmar',
    cancelLabel: 'Cancelar',
    tone: 'primary',
    resolver: null,
});

/**
 * Promise-based confirmation. Render <ConfirmHost /> once (AppLayout does).
 *
 *   if (await confirm({ title: 'Remover item?', tone: 'danger' })) { ... }
 */
export function useConfirm() {
    function confirm(options = {}) {
        return new Promise((resolve) => {
            Object.assign(state, {
                open: true,
                title: options.title ?? 'Tem certeza?',
                message: options.message ?? '',
                confirmLabel: options.confirmLabel ?? 'Confirmar',
                cancelLabel: options.cancelLabel ?? 'Cancelar',
                tone: options.tone ?? 'primary',
                resolver: resolve,
            });
        });
    }

    function settle(result) {
        state.open = false;
        state.resolver?.(result);
        state.resolver = null;
    }

    return { state, confirm, settle };
}

/**
 * Confirm first, then run an Inertia visit (delete / patch / post).
 *
 *   const confirmVisit = useConfirmedVisit();
 *   confirmVisit('/plataforma/client-contacts/3', { method: 'delete', title: 'Remover contato?', tone: 'danger' });
 */
export function useConfirmedVisit() {
    const { confirm } = useConfirm();

    return async function confirmVisit(url, { method = 'post', data = {}, ...dialog } = {}) {
        if (await confirm(dialog)) {
            router.visit(url, { method, data, preserveScroll: true });
        }
    };
}
