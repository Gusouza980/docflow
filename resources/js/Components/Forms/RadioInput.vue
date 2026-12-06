<script setup>
defineProps({
    modelValue: { type: [String, Number], default: null },
    value: { type: [String, Number], required: true },
    name: { type: String, required: true },
    label: { type: String, required: true },
    description: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <label :class="['group inline-flex min-h-10 items-start gap-2.5 py-2 text-sm', disabled ? 'cursor-not-allowed opacity-55' : 'cursor-pointer']">
        <span class="relative mt-0.5 flex h-[18px] w-[18px] shrink-0">
            <input type="radio" :name="name" :value="value" :checked="modelValue === value" :disabled="disabled" class="peer sr-only" @change="$emit('update:modelValue', value)" />
            <span class="h-full w-full rounded-full border border-slate-300 bg-white shadow-xs transition peer-checked:border-blue-600 peer-checked:border-[5px] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-blue-500 group-hover:border-slate-400" />
        </span>
        <span>
            <span class="font-medium text-slate-800">{{ label }}</span>
            <span v-if="description" class="mt-0.5 block text-xs font-normal text-slate-500">{{ description }}</span>
        </span>
    </label>
</template>
