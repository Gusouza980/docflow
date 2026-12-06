<script setup>
import FieldWrapper from './FieldWrapper.vue';
import Icon from '../Icons/Icon.vue';

defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, default: () => [] },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div class="relative">
            <select
                :id="id"
                :value="modelValue"
                :aria-describedby="describedBy"
                :aria-invalid="Boolean(error) || undefined"
                :disabled="disabled"
                class="field-control appearance-none pr-9"
                @change="$emit('update:modelValue', $event.target.value)"
            >
                <option v-for="option in options" :key="option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
            </select>
            <Icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" />
        </div>
    </FieldWrapper>
</template>
