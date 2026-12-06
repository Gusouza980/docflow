<script setup>
/* items: { title, description?, meta?, icon?, tone? } — newest first. */
import Icon from '../Icons/Icon.vue';

defineProps({
    items: { type: Array, required: true },
});

const tones = {
    neutral: 'bg-slate-100 text-slate-500',
    primary: 'bg-blue-100 text-blue-600',
    success: 'bg-emerald-100 text-emerald-600',
    warning: 'bg-amber-100 text-amber-600',
    danger: 'bg-red-100 text-red-600',
};
</script>

<template>
    <ol class="relative grid gap-0">
        <li v-for="(item, index) in items" :key="index" class="relative flex gap-3 pb-5 last:pb-0">
            <span v-if="index < items.length - 1" class="absolute left-[13px] top-7 h-[calc(100%-1.75rem)] w-px bg-slate-200" aria-hidden="true" />
            <span :class="['z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full ring-4 ring-white', tones[item.tone] ?? tones.neutral]"><Icon :name="item.icon ?? 'clock'" :size="14" /></span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-sm font-medium text-slate-900">{{ item.title }}</p>
                <p v-if="item.description" class="mt-0.5 text-sm text-slate-600">{{ item.description }}</p>
                <p v-if="item.meta" class="mt-0.5 text-xs text-slate-400">{{ item.meta }}</p>
            </div>
        </li>
    </ol>
</template>
