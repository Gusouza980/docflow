import { reactive } from 'vue';

const state = reactive({ toasts: [] });
let nextId = 1;

/**
 * Global toast queue. Render <ToastHost /> once (AppLayout does) and call
 * `useToast().success('Salvo')` from anywhere.
 */
export function useToast() {
    function dismiss(id) {
        const index = state.toasts.findIndex((toast) => toast.id === id);

        if (index !== -1) {
            state.toasts.splice(index, 1);
        }
    }

    function push(tone, title, options = {}) {
        const id = nextId++;
        const duration = options.duration ?? (tone === 'danger' ? 8000 : 5000);

        state.toasts.push({ id, tone, title, message: options.message ?? null, action: options.action ?? null });

        if (duration > 0) {
            setTimeout(() => dismiss(id), duration);
        }

        return id;
    }

    return {
        toasts: state.toasts,
        dismiss,
        push,
        success: (title, options) => push('success', title, options),
        info: (title, options) => push('info', title, options),
        warning: (title, options) => push('warning', title, options),
        danger: (title, options) => push('danger', title, options),
    };
}
