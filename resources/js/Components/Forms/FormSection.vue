<script setup>
/*
 * Groups related fields inside a form/modal. `inline` puts the title on the
 * left and fields on the right (wide modals); default stacks them.
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    inline: { type: Boolean, default: false },
});
</script>

<template>
    <section :class="['border-b border-slate-100 py-5 first:pt-0 last:border-b-0 last:pb-0', inline ? 'grid gap-4 md:grid-cols-[13rem_1fr] md:gap-8' : 'grid gap-4']">
        <header>
            <h3 class="text-sm font-semibold text-slate-900">{{ title }}</h3>
            <p v-if="description" class="mt-1 text-xs leading-5 text-slate-500">{{ description }}</p>
        </header>
        <div class="grid min-w-0 grid-cols-1 gap-4">
            <slot />
        </div>
    </section>
</template>
