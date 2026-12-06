<script setup>
/* A titled specimen box used by the style guide. */
defineProps({
    title: { type: String, required: true },
    note: { type: String, default: null },
});
</script>

<template>
    <article class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <header class="flex items-baseline justify-between gap-3 border-b border-slate-100 px-5 py-3">
            <h3 class="text-sm font-semibold text-slate-900">{{ title }}</h3>
            <p v-if="note" class="text-xs text-slate-500">{{ note }}</p>
        </header>
        <div class="p-5"><slot /></div>
    </article>
</template>
