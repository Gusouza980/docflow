<script setup>
import Icon from '../Icons/Icon.vue';

defineProps({
    tone: { type: String, default: 'info' },
    title: { type: String, default: null },
    dismissible: { type: Boolean, default: false },
});

defineEmits(['dismiss']);

const tones = {
    info: ['bg-blue-50 text-blue-900 ring-blue-200', 'info', 'text-blue-600'],
    success: ['bg-emerald-50 text-emerald-900 ring-emerald-200', 'check-circle', 'text-emerald-600'],
    warning: ['bg-amber-50 text-amber-900 ring-amber-200', 'alert', 'text-amber-600'],
    danger: ['bg-red-50 text-red-900 ring-red-200', 'x-circle', 'text-red-600'],
};
</script>

<template>
    <div :class="['flex items-start gap-3 rounded-xl p-3.5 text-sm ring-1 ring-inset', (tones[tone] ?? tones.info)[0]]" :role="tone === 'danger' ? 'alert' : 'status'">
        <Icon :name="(tones[tone] ?? tones.info)[1]" :size="18" :class="['mt-px', (tones[tone] ?? tones.info)[2]]" />
        <div class="min-w-0 flex-1">
            <p v-if="title" class="font-semibold">{{ title }}</p>
            <div :class="title ? 'mt-0.5 opacity-90' : 'font-medium'"><slot /></div>
            <div v-if="$slots.actions" class="mt-2 flex gap-2"><slot name="actions" /></div>
        </div>
        <button v-if="dismissible" type="button" class="focus-ring -m-1 flex h-7 w-7 items-center justify-center rounded-md opacity-60 hover:bg-black/5 hover:opacity-100" aria-label="Dispensar aviso" @click="$emit('dismiss')">
            <Icon name="x" :size="14" />
        </button>
    </div>
</template>
