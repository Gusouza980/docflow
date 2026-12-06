<script setup>
/* Linear progress through a multi-step form. steps: { label, description? } */
import Icon from '../Icons/Icon.vue';

defineProps({
    steps: { type: Array, required: true },
    current: { type: Number, default: 0 },
});
</script>

<template>
    <ol class="flex items-center gap-2" aria-label="Etapas">
        <li v-for="(step, index) in steps" :key="step.label" class="flex min-w-0 flex-1 items-center gap-2 last:flex-none" :aria-current="index === current ? 'step' : undefined">
            <span :class="['flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums transition', index < current ? 'bg-blue-600 text-white' : index === current ? 'bg-blue-50 text-blue-700 ring-2 ring-blue-600' : 'bg-slate-100 text-slate-400']">
                <Icon v-if="index < current" name="check" :size="14" :stroke-width="3" />
                <template v-else>{{ index + 1 }}</template>
            </span>
            <span :class="['hidden truncate text-sm font-medium sm:block', index <= current ? 'text-slate-900' : 'text-slate-400']">{{ step.label }}</span>
            <span v-if="index < steps.length - 1" :class="['h-px flex-1 transition', index < current ? 'bg-blue-600' : 'bg-slate-200']" />
        </li>
    </ol>
</template>
