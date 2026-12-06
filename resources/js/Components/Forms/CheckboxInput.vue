<script setup>
import { ref, watch } from 'vue';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, required: true },
    description: { type: String, default: null },
    indeterminate: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const input = ref(null);
watch(() => props.indeterminate, (value) => { if (input.value) input.value.indeterminate = value; }, { immediate: true, flush: 'post' });
</script>

<template>
    <label :class="['group inline-flex min-h-10 items-start gap-2.5 py-2 text-sm', disabled ? 'cursor-not-allowed opacity-55' : 'cursor-pointer']">
        <span class="relative mt-0.5 flex h-[18px] w-[18px] shrink-0">
            <input ref="input" type="checkbox" :checked="modelValue" :disabled="disabled" class="peer sr-only" @change="$emit('update:modelValue', $event.target.checked)" />
            <span class="flex h-full w-full items-center justify-center rounded-md border border-slate-300 bg-white shadow-xs transition peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-indeterminate:border-blue-600 peer-indeterminate:bg-blue-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-blue-500 group-hover:border-slate-400" />
            <Icon v-if="modelValue && !indeterminate" name="check" :size="13" :stroke-width="3" class="pointer-events-none absolute left-[2.5px] top-[2.5px] text-white" />
            <Icon v-else-if="indeterminate" name="minus" :size="13" :stroke-width="3" class="pointer-events-none absolute left-[2.5px] top-[2.5px] text-white" />
        </span>
        <span>
            <span class="font-medium text-slate-800">{{ label }}</span>
            <span v-if="description" class="mt-0.5 block text-xs font-normal text-slate-500">{{ description }}</span>
        </span>
    </label>
</template>
