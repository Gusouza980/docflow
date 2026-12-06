<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: String, default: 'md' },
});

const sizes = {
    xs: 'h-5 w-5 text-[9px]',
    sm: 'h-6 w-6 text-[10px]',
    md: 'h-8 w-8 text-xs',
    lg: 'h-10 w-10 text-sm',
    xl: 'h-12 w-12 text-base',
};

const palette = [
    'bg-blue-100 text-blue-800',
    'bg-teal-100 text-teal-800',
    'bg-amber-100 text-amber-800',
    'bg-violet-100 text-violet-800',
    'bg-rose-100 text-rose-800',
    'bg-emerald-100 text-emerald-800',
];

const initials = computed(() => props.name.split(' ').filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase());
const tone = computed(() => palette[[...props.name].reduce((sum, char) => sum + char.charCodeAt(0), 0) % palette.length]);
</script>

<template>
    <span :class="['inline-flex shrink-0 select-none items-center justify-center rounded-full font-semibold ring-2 ring-white', sizes[size] ?? sizes.md, tone]" :title="name">
        {{ initials }}
    </span>
</template>
