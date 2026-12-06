<script setup>
import Icon from '../Icons/Icon.vue';

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: null },
    icon: { type: String, default: null },
    tone: { type: String, default: 'primary' },
    /** Percentage change vs. previous period; positive is good unless `invertTrend`. */
    trend: { type: Number, default: null },
    invertTrend: { type: Boolean, default: false },
});

const tones = {
    primary: 'bg-blue-50 text-blue-600',
    success: 'bg-emerald-50 text-emerald-600',
    warning: 'bg-amber-50 text-amber-600',
    danger: 'bg-red-50 text-red-600',
    neutral: 'bg-slate-100 text-slate-600',
};
</script>

<template>
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <p class="text-[13px] font-medium text-slate-500">{{ label }}</p>
            <span v-if="icon" :class="['flex h-8 w-8 items-center justify-center rounded-lg', tones[tone] ?? tones.primary]"><Icon :name="icon" :size="16" /></span>
        </div>
        <p class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight text-slate-900">{{ value }}</p>
        <p v-if="trend !== null || hint" class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
            <span v-if="trend !== null" :class="['inline-flex items-center gap-0.5 font-semibold tabular-nums', (trend >= 0) !== invertTrend ? 'text-emerald-600' : 'text-red-600']">
                <Icon :name="trend >= 0 ? 'arrow-up' : 'arrow-down'" :size="12" :stroke-width="2.4" />{{ Math.abs(trend) }}%
            </span>
            {{ hint }}
        </p>
    </div>
</template>
