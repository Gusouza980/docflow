<script setup>
defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, required: true },
    description: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="flex min-h-10 items-start gap-3 py-1.5">
        <button
            type="button"
            role="switch"
            :aria-checked="modelValue"
            :disabled="disabled"
            :class="['focus-ring relative mt-0.5 h-6 w-10 shrink-0 rounded-full transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-50', modelValue ? 'bg-blue-600' : 'bg-slate-300']"
            @click="$emit('update:modelValue', !modelValue)"
        >
            <span :class="['absolute left-1 top-1 h-4 w-4 rounded-full bg-white shadow transition-transform duration-150', modelValue ? 'translate-x-4' : '']" />
        </button>
        <span class="cursor-pointer text-sm" @click="!disabled && $emit('update:modelValue', !modelValue)">
            <span class="font-medium text-slate-800">{{ label }}</span>
            <span v-if="description" class="mt-0.5 block text-xs text-slate-500">{{ description }}</span>
        </span>
    </div>
</template>
