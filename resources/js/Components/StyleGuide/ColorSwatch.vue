<script setup>
defineProps({
    name: { type: String, required: true },
    token: { type: String, required: true },
    hex: { type: String, required: true },
    description: { type: String, required: true },
});
</script>

<template>
    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="h-16" :style="{ backgroundColor: hex }" />
        <div class="p-3">
            <div class="flex items-start justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-900">{{ name }}</h3>
                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">{{ hex }}</code>
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ description }}</p>
            <p class="mt-1 font-mono text-[11px] text-slate-400">{{ token }}</p>
        </div>
    </article>
</template>
