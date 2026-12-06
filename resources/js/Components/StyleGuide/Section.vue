<script setup>
defineProps({
    id: { type: String, default: null },
    title: { type: String, required: true },
    description: { type: String, required: true },
});
</script>

<template>
    <section :id="id" class="scroll-mt-24">
        <div class="mb-4 max-w-3xl">
            <h2 class="text-xl font-semibold tracking-tight text-slate-900">{{ title }}</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">{{ description }}</p>
        </div>
        <div class="grid gap-4">
            <slot />
        </div>
    </section>
</template>
