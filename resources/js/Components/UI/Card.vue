<script setup>
defineProps({
    title: { type: String, default: null },
    subtitle: { type: String, default: null },
    padded: { type: Boolean, default: true },
    flush: { type: Boolean, default: false },
});
</script>

<template>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div v-if="title || subtitle || $slots.actions" class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h3 v-if="title" class="text-[15px] font-semibold text-slate-900">{{ title }}</h3>
                <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2"><slot name="actions" /></div>
        </div>
        <div :class="flush ? '' : padded ? 'p-5' : ''">
            <slot />
        </div>
        <div v-if="$slots.footer" class="border-t border-slate-100 bg-slate-50/60 px-5 py-3"><slot name="footer" /></div>
    </section>
</template>
