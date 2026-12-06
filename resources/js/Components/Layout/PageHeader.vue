<script setup>
/* In-page heading: description (and optional title) on the left, primary actions on the right. The layout topbar already shows the page title. */
defineProps({
    title: { type: String, default: null },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h2 v-if="title" class="text-xl font-semibold tracking-tight text-slate-900">{{ title }}</h2>
            <p v-if="description || $slots.description" :class="['max-w-2xl text-sm text-slate-500', title ? 'mt-0.5' : '']"><slot name="description">{{ description }}</slot></p>
        </div>
        <div v-if="$slots.default" class="flex shrink-0 flex-wrap items-center gap-2"><slot /></div>
    </div>
</template>
