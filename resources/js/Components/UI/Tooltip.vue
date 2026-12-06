<script setup>
defineProps({
    text: { type: String, required: true },
    disabled: { type: Boolean, default: false },
    side: { type: String, default: 'top' },
});
</script>

<template>
    <span class="group/tip relative inline-flex">
        <slot />
        <span
            v-if="!disabled"
            role="tooltip"
            :class="[
                'pointer-events-none absolute left-1/2 z-50 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-xs font-medium text-white shadow-md group-hover/tip:block group-focus-within/tip:block',
                side === 'bottom' ? 'top-full mt-2' : 'bottom-full mb-2',
            ]"
        >
            {{ text }}
        </span>
    </span>
</template>
