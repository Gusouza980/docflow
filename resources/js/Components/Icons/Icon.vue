<script setup>
import { computed } from 'vue';
import { ICONS } from './icons';



const props = defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 18 },
    strokeWidth: { type: Number, default: null },
});

const icon = computed(() => {
    const entry = ICONS[props.name] ?? ICONS.info;

    return typeof entry === 'string' ? { d: entry, width: 1.75 } : entry;
});
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-linecap="round"
        stroke-linejoin="round"
        :stroke-width="strokeWidth ?? icon.width"
        :width="size"
        :height="size"
        aria-hidden="true"
        focusable="false"
        class="shrink-0"
    >
        <path :d="icon.d" />
    </svg>
</template>
