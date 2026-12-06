<script setup>
import Icon from '../Icons/Icon.vue';

defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Buscar' },
    label: { type: String, default: 'Buscar' },
    size: { type: String, default: 'md' },
});

defineEmits(['update:modelValue', 'clear']);
</script>

<template>
    <label class="relative block">
        <span class="sr-only">{{ label }}</span>
        <Icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input
            type="search"
            :value="modelValue"
            :placeholder="placeholder"
            :class="['field-control pl-9 pr-9 [&::-webkit-search-cancel-button]:hidden', size === 'sm' ? 'min-h-8 py-1 text-[13px]' : '']"
            @input="$emit('update:modelValue', $event.target.value)"
        />
        <button
            v-if="modelValue"
            type="button"
            class="focus-ring absolute right-2 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
            aria-label="Limpar busca"
            @click="$emit('update:modelValue', ''); $emit('clear')"
        >
            <Icon name="x" :size="14" />
        </button>
    </label>
</template>
