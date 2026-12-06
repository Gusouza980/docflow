<script setup>
/* Radio cards: pick one option that needs a short explanation. */
import Icon from '../Icons/Icon.vue';

defineProps({
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, required: true },
    label: { type: String, default: null },
    columns: { type: Number, default: 2 },
    error: { type: String, default: null },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <fieldset class="grid gap-2">
        <legend v-if="label" class="mb-1.5 text-[13px] font-medium text-slate-700">{{ label }}</legend>
        <div :class="['grid gap-2', columns === 3 ? 'sm:grid-cols-3' : columns === 1 ? '' : 'sm:grid-cols-2']" role="radiogroup">
            <button
                v-for="option in options"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="String(modelValue) === String(option.value)"
                :disabled="option.disabled"
                :class="[
                    'focus-ring flex items-start gap-3 rounded-xl border p-3 text-left transition disabled:cursor-not-allowed disabled:opacity-50',
                    String(modelValue) === String(option.value) ? 'border-blue-500 bg-blue-50/60 ring-1 ring-blue-500' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50',
                ]"
                @click="$emit('update:modelValue', option.value)"
            >
                <span v-if="option.icon" :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', String(modelValue) === String(option.value) ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-500']">
                    <Icon :name="option.icon" :size="18" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-slate-900">{{ option.label }}</span>
                    <span v-if="option.description" class="mt-0.5 block text-xs leading-5 text-slate-500">{{ option.description }}</span>
                </span>
                <span :class="['mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition', String(modelValue) === String(option.value) ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white']">
                    <Icon v-if="String(modelValue) === String(option.value)" name="check" :size="12" :stroke-width="3" />
                </span>
            </button>
        </div>
        <p v-if="error" class="text-xs font-medium text-red-600" role="alert">{{ error }}</p>
    </fieldset>
</template>
