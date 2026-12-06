<script setup>
import Button from '../UI/Button.vue';
import Icon from '../Icons/Icon.vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    actionLabel: { type: String, default: null },
    icon: { type: String, default: 'inbox' },
    compact: { type: Boolean, default: false },
});

defineEmits(['action']);
</script>

<template>
    <div :class="['text-center', compact ? 'py-6' : 'py-10']">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-200"><Icon :name="icon" :size="22" /></span>
        <h3 class="mt-4 text-sm font-semibold text-slate-900">{{ title }}</h3>
        <p v-if="description" class="mx-auto mt-1 max-w-sm text-sm leading-6 text-slate-500">{{ description }}</p>
        <div v-if="actionLabel || $slots.actions" class="mt-5 flex justify-center gap-2">
            <slot name="actions"><Button size="sm" icon="plus" @click="$emit('action')">{{ actionLabel }}</Button></slot>
        </div>
    </div>
</template>
