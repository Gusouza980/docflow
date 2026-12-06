<script setup>
import { computed } from 'vue';

const props = defineProps({
    value: { type: Number, default: 0 },
    max: { type: Number, default: 100 },
    tone: { type: String, default: 'primary' },
    label: { type: String, default: null },
    showValue: { type: Boolean, default: false },
});

const percent = computed(() => (props.max > 0 ? Math.min(100, Math.max(0, (props.value / props.max) * 100)) : 0));
const tones = { primary: 'bg-blue-600', success: 'bg-emerald-500', warning: 'bg-amber-500', danger: 'bg-red-500' };
</script>

<template>
    <div>
        <div v-if="label || showValue" class="mb-1.5 flex justify-between text-xs font-medium text-slate-600">
            <span>{{ label }}</span>
            <span v-if="showValue" class="tabular-nums">{{ Math.round(percent) }}%</span>
        </div>
        <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" :aria-valuenow="value" aria-valuemin="0" :aria-valuemax="max" :aria-label="label ?? 'Progresso'">
            <div :class="['h-full rounded-full transition-all duration-300', tones[tone] ?? tones.primary]" :style="{ width: `${percent}%` }" />
        </div>
    </div>
</template>
