<script setup>
defineProps({
    tone: { type: String, default: 'neutral' },
    dot: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
});

const tones = {
    neutral: ['bg-slate-100 text-slate-700 ring-slate-200', 'bg-slate-400'],
    primary: ['bg-blue-50 text-blue-700 ring-blue-200', 'bg-blue-500'],
    secondary: ['bg-teal-50 text-teal-700 ring-teal-200', 'bg-teal-500'],
    info: ['bg-sky-50 text-sky-700 ring-sky-200', 'bg-sky-500'],
    warning: ['bg-amber-50 text-amber-800 ring-amber-200', 'bg-amber-500'],
    danger: ['bg-red-50 text-red-700 ring-red-200', 'bg-red-500'],
    success: ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full font-medium ring-1 ring-inset',
            size === 'sm' ? 'h-5 px-2 text-[11px]' : 'h-6 px-2.5 text-xs',
            (tones[tone] ?? tones.neutral)[0],
        ]"
    >
        <span v-if="dot" :class="['h-1.5 w-1.5 rounded-full', (tones[tone] ?? tones.neutral)[1]]" aria-hidden="true" />
        <slot />
    </span>
</template>
