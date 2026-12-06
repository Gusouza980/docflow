<script setup>
/*
 * Modal dialog. Teleported to <body>, traps focus, closes on Esc / backdrop.
 * Slots: default (body) · footer (replaces footer) · actions (primary buttons,
 * after the cancel button) · footer-start (left side, e.g. a summary).
 * Pass `persistent` to ignore backdrop clicks while a form has unsaved input.
 */
import { computed, ref } from 'vue';
import Button from '../UI/Button.vue';
import Icon from '../Icons/Icon.vue';
import { useOverlay } from '../../composables/useOverlay';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    description: { type: String, default: null },
    size: { type: String, default: 'lg' },
    icon: { type: String, default: null },
    persistent: { type: Boolean, default: false },
    closeLabel: { type: String, default: 'Cancelar' },
    hideClose: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const panel = ref(null);
const sizes = {
    sm: 'sm:max-w-md',
    md: 'sm:max-w-xl',
    lg: 'sm:max-w-3xl',
    xl: 'sm:max-w-5xl',
    full: 'sm:max-w-[min(96rem,calc(100vw-3rem))]',
};
const titleId = computed(() => `modal-title-${props.title.replace(/\W+/g, '-').toLowerCase()}`);

useOverlay(panel, () => emit('close'), { open: () => props.open });

function onBackdrop() {
    if (!props.persistent) {
        emit('close');
    }
}
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/50 animate-ds-fade sm:items-center sm:p-6" @mousedown.self="onBackdrop">
            <div
                ref="panel"
                tabindex="-1"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                :class="['flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl outline-none animate-ds-sheet sm:max-h-[calc(100vh-3rem)] sm:rounded-2xl sm:animate-ds-pop', sizes[size] ?? sizes.lg]"
            >
                <header class="flex shrink-0 items-start gap-3 border-b border-slate-100 px-6 py-4">
                    <span v-if="icon" class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100"><Icon :name="icon" :size="18" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 :id="titleId" class="text-base font-semibold leading-6 text-slate-900">{{ title }}</h2>
                        <p v-if="description" class="mt-0.5 text-sm leading-5 text-slate-500">{{ description }}</p>
                    </div>
                    <button type="button" class="focus-ring -mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Fechar" @click="emit('close')">
                        <Icon name="x" :size="18" />
                    </button>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                    <slot />
                </div>

                <footer v-if="!hideClose || $slots.actions || $slots.footer" class="flex shrink-0 flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 text-sm text-slate-500"><slot name="footer-start" /></div>
                    <div class="flex items-center justify-end gap-2">
                        <template v-if="$slots.footer">
                            <slot name="footer" />
                        </template>
                        <template v-else>
                            <Button v-if="!hideClose" variant="secondary" @click="emit('close')">{{ closeLabel }}</Button>
                            <slot name="actions" />
                        </template>
                    </div>
                </footer>
            </div>
        </div>
    </Teleport>
</template>
