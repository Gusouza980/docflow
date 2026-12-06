<script setup>
import Icon from '../Icons/Icon.vue';

defineProps({
    tone: { type: String, default: 'success' },
    title: { type: String, required: true },
    message: { type: String, default: null },
});

defineEmits(['dismiss']);

const tones = {
    success: ['check-circle', 'text-emerald-500'],
    info: ['info', 'text-blue-400'],
    warning: ['alert', 'text-amber-400'],
    danger: ['x-circle', 'text-red-400'],
};
</script>

<template>
    <div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-slate-900 p-3.5 text-white shadow-lg ring-1 ring-white/10 animate-ds-toast" :role="tone === 'danger' ? 'alert' : 'status'">
        <Icon :name="(tones[tone] ?? tones.success)[0]" :size="18" :class="['mt-px', (tones[tone] ?? tones.success)[1]]" />
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold">{{ title }}</p>
            <p v-if="message" class="mt-0.5 text-sm text-slate-300">{{ message }}</p>
        </div>
        <button type="button" class="focus-ring -m-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-slate-400 hover:bg-white/10 hover:text-white" aria-label="Fechar aviso" @click="$emit('dismiss')">
            <Icon name="x" :size="14" />
        </button>
    </div>
</template>
