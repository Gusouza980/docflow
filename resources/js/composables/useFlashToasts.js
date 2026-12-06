import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from './useToast';

/**
 * Turns the server flash ("status" / "error") into toasts on every visit.
 * Call once per layout; pages should not render their own flash alerts.
 */
export function useFlashToasts() {
    const page = usePage();
    const toast = useToast();

    watch(
        () => page.props.flash,
        (flash) => {
            if (flash?.status) {
                toast.success(flash.status);
            }

            if (flash?.error) {
                toast.danger(flash.error);
            }
        },
        { immediate: true },
    );
}
