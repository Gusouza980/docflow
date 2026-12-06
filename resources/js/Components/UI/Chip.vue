<script setup>
import Icon from '../Icons/Icon.vue';

defineProps({
    removable: { type: Boolean, default: false },
    tone: { type: String, default: 'primary' },
    disabled: { type: Boolean, default: false },
});

defineEmits(['remove']);

const tones = {
    primary: 'bg-blue-50 text-blue-800 ring-blue-200',
    neutral: 'bg-slate-100 text-slate-700 ring-slate-200',
};
</script>

<template>
    <span :class="['inline-flex max-w-full items-center gap-1 rounded-md py-0.5 pl-2 text-xs font-medium ring-1 ring-inset', removable ? 'pr-0.5' : 'pr-2', tones[tone] ?? tones.primary]">
        <span class="truncate"><slot /></span>
        <button
            v-if="removable"
            type="button"
            :disabled="disabled"
            class="focus-ring inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-current opacity-60 transition hover:bg-black/10 hover:opacity-100 disabled:pointer-events-none"
            aria-label="Remover"
            @click.stop="$emit('remove')"
            @mousedown.prevent
        >
            <Icon name="x" :size="12" :stroke-width="2.4" />
        </button>
    </span>
</template>
