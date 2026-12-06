<script setup>
import { ref } from 'vue';
import Icon from '../Icons/Icon.vue';
import { useOverlay } from '../../composables/useOverlay';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    description: { type: String, default: null },
    size: { type: String, default: 'md' },
    side: { type: String, default: 'right' },
});

const emit = defineEmits(['close']);

const panel = ref(null);
const sizes = { sm: 'max-w-sm', md: 'max-w-xl', lg: 'max-w-3xl' };

useOverlay(panel, () => emit('close'), { open: () => props.open });
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-50 flex bg-slate-950/50 animate-ds-fade" @mousedown.self="emit('close')">
            <aside ref="panel" tabindex="-1" role="dialog" aria-modal="true" :aria-label="title" :class="['flex h-full w-full flex-col bg-white shadow-xl outline-none', side === 'left' ? 'mr-auto animate-ds-slide-right' : 'ml-auto animate-ds-slide-left', sizes[size] ?? sizes.md]">
                <header class="flex shrink-0 items-start gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-semibold leading-6 text-slate-900">{{ title }}</h2>
                        <p v-if="description" class="mt-0.5 text-sm text-slate-500">{{ description }}</p>
                    </div>
                    <button type="button" class="focus-ring -mr-2 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Fechar painel" @click="emit('close')">
                        <Icon name="x" :size="18" />
                    </button>
                </header>
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    <slot />
                </div>
                <footer v-if="$slots.footer" class="shrink-0 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5">
                    <slot name="footer" />
                </footer>
            </aside>
        </div>
    </Teleport>
</template>
