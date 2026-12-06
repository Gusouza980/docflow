<script setup>
import { computed } from 'vue';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    type: { type: String, default: 'button' },
    icon: { type: String, default: null },
    iconRight: { type: String, default: null },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
});

const variants = {
    primary: 'bg-blue-600 text-white shadow-sm shadow-blue-900/20 ring-1 ring-inset ring-blue-700/60 hover:bg-blue-700 active:bg-blue-800',
    secondary: 'border border-slate-300 bg-white text-slate-800 shadow-xs hover:border-slate-400 hover:bg-slate-50 active:bg-slate-100',
    soft: 'bg-blue-50 text-blue-700 hover:bg-blue-100 active:bg-blue-200',
    ghost: 'bg-transparent text-slate-700 hover:bg-slate-100 active:bg-slate-200',
    danger: 'bg-red-600 text-white shadow-sm ring-1 ring-inset ring-red-700/60 hover:bg-red-700 active:bg-red-800',
    'danger-soft': 'bg-red-50 text-red-700 hover:bg-red-100 active:bg-red-200',
    link: 'h-auto min-h-0 px-0 text-blue-700 hover:text-blue-800 hover:underline',
};

const sizes = {
    xs: 'h-7 gap-1.5 px-2.5 text-xs',
    sm: 'h-8 gap-1.5 px-3 text-[13px]',
    md: 'h-10 gap-2 px-4 text-sm',
    lg: 'h-12 gap-2 px-6 text-[15px]',
};

const iconSize = { xs: 14, sm: 15, md: 17, lg: 18 };

const classes = computed(() => [
    'focus-ring inline-flex shrink-0 select-none items-center justify-center whitespace-nowrap rounded-lg font-semibold transition duration-100 disabled:cursor-not-allowed disabled:opacity-55 disabled:shadow-none',
    variants[props.variant] ?? variants.primary,
    props.variant === 'link' ? '' : (sizes[props.size] ?? sizes.md),
    props.block ? 'w-full' : '',
]);
</script>

<template>
    <button :type="type" :class="classes" :disabled="disabled || loading" :aria-busy="loading || undefined">
        <span v-if="loading" class="h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true" />
        <Icon v-else-if="icon" :name="icon" :size="iconSize[size] ?? 17" />
        <slot />
        <Icon v-if="iconRight && !loading" :name="iconRight" :size="iconSize[size] ?? 17" />
    </button>
</template>
