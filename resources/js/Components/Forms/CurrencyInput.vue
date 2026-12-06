<script setup>
import FieldWrapper from './FieldWrapper.vue';
import { formatBrlInput } from '../../lib/money';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: [String, Number], default: '' },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
    placeholder: { type: String, default: '0,00' },
});

const emit = defineEmits(['update:modelValue']);

function onInput(event) {
    emit('update:modelValue', event.target.value);
}

function onBlur(event) {
    const formatted = formatBrlInput(event.target.value);

    if (formatted !== String(props.modelValue ?? '')) {
        emit('update:modelValue', formatted);
    }
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div class="field-shell flex min-h-10 items-center overflow-hidden" :aria-invalid="Boolean(error) || undefined" :aria-disabled="disabled || undefined">
            <span class="flex self-stretch items-center border-r border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-500">R$</span>
            <input
                :id="id"
                type="text"
                inputmode="decimal"
                :value="modelValue"
                :placeholder="placeholder"
                :aria-describedby="describedBy"
                :aria-invalid="Boolean(error) || undefined"
                :disabled="disabled"
                class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-right text-sm tabular-nums text-slate-900 outline-none placeholder:text-slate-400 disabled:cursor-not-allowed"
                @input="onInput"
                @blur="onBlur"
            />
        </div>
    </FieldWrapper>
</template>
