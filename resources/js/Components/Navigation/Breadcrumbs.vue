<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '../Icons/Icon.vue';

defineProps({
    items: { type: Array, required: true },
});
</script>

<template>
    <nav class="flex flex-wrap items-center gap-1 text-[13px] text-slate-500" aria-label="Breadcrumb">
        <template v-for="(item, index) in items" :key="item.label">
            <Link v-if="item.href && index < items.length - 1" :href="item.href" class="focus-ring rounded font-medium hover:text-blue-700">{{ item.label }}</Link>
            <span v-else :class="index === items.length - 1 ? 'font-semibold text-slate-700' : 'font-medium'" :aria-current="index === items.length - 1 ? 'page' : undefined">{{ item.label }}</span>
            <Icon v-if="index < items.length - 1" name="chevron-right" :size="13" class="text-slate-300" />
        </template>
    </nav>
</template>
