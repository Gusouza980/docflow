<script setup>
import Icon from '../Icons/Icon.vue';
import Tooltip from './Tooltip.vue';

defineProps({
    label: { type: String, required: true },
    icon: { type: String, default: null },
    size: { type: String, default: 'md' },
    variant: { type: String, default: 'secondary' },
    type: { type: String, default: 'button' },
    disabled: { type: Boolean, default: false },
    tooltip: { type: Boolean, default: true },
});

const sizeClasses = {
    xs: 'h-7 w-7',
    sm: 'h-8 w-8',
    md: 'h-10 w-10',
};

const iconSizes = { xs: 14, sm: 16, md: 18 };

const variantClasses = {
    secondary: 'border border-slate-300 bg-white text-slate-600 shadow-xs hover:border-slate-400 hover:bg-slate-50 hover:text-slate-900',
    ghost: 'bg-transparent text-slate-500 hover:bg-slate-100 hover:text-slate-900',
    danger: 'border border-red-200 bg-red-50 text-red-700 hover:bg-red-100',
    'danger-ghost': 'bg-transparent text-slate-400 hover:bg-red-50 hover:text-red-600',
};
</script>

<template>
    <Tooltip :text="label" :disabled="!tooltip">
        <button
            :type="type"
            :aria-label="label"
            :disabled="disabled"
            :class="[
                'focus-ring inline-flex items-center justify-center rounded-lg transition duration-100 disabled:cursor-not-allowed disabled:opacity-50',
                sizeClasses[size] ?? sizeClasses.md,
                variantClasses[variant] ?? variantClasses.secondary,
            ]"
        >
            <slot><Icon v-if="icon" :name="icon" :size="iconSizes[size] ?? 18" /></slot>
        </button>
    </Tooltip>
</template>
