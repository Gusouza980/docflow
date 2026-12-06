<script setup>
/* Stepper for small counts (days, quantities). v-model is a Number, or '' when empty. */
import FieldWrapper from './FieldWrapper.vue';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: [Number, String], default: '' },
    min: { type: Number, default: null },
    max: { type: Number, default: null },
    step: { type: Number, default: 1 },
    suffix: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

function clamp(value) {
    let next = value;

    if (props.min !== null) {
        next = Math.max(props.min, next);
    }

    if (props.max !== null) {
        next = Math.min(props.max, next);
    }

    return next;
}

function bump(direction) {
    const current = props.modelValue === '' ? (props.min ?? 0) - (direction > 0 ? props.step : 0) : Number(props.modelValue);

    emit('update:modelValue', clamp(Math.round((current + direction * props.step) * 1e6) / 1e6));
}

function onInput(event) {
    const raw = event.target.value.replace(/[^\d-]/g, '');

    emit('update:modelValue', raw === '' || raw === '-' ? '' : Number(raw));
}

function onBlur() {
    if (props.modelValue !== '') {
        emit('update:modelValue', clamp(Number(props.modelValue)));
    }
}

function onKeydown(event) {
    if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
        event.preventDefault();
        bump(event.key === 'ArrowUp' ? 1 : -1);
    }
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div class="field-shell flex min-h-10 items-stretch overflow-hidden" :aria-invalid="Boolean(error) || undefined" :aria-disabled="disabled || undefined">
            <button type="button" tabindex="-1" :disabled="disabled || (min !== null && modelValue !== '' && Number(modelValue) <= min)" class="flex w-9 shrink-0 items-center justify-center border-r border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 disabled:pointer-events-none disabled:opacity-40" aria-label="Diminuir" @click="bump(-1)">
                <Icon name="minus" :size="14" :stroke-width="2.2" />
            </button>
            <input
                :id="id"
                type="text"
                inputmode="numeric"
                :value="modelValue"
                :disabled="disabled"
                :aria-describedby="describedBy"
                :aria-invalid="Boolean(error) || undefined"
                class="min-w-0 flex-1 border-0 bg-transparent px-2 text-center text-sm tabular-nums text-slate-900 outline-none disabled:cursor-not-allowed"
                @input="onInput"
                @blur="onBlur"
                @keydown="onKeydown"
            />
            <span v-if="suffix" class="flex items-center pr-2 text-sm text-slate-500">{{ suffix }}</span>
            <button type="button" tabindex="-1" :disabled="disabled || (max !== null && modelValue !== '' && Number(modelValue) >= max)" class="flex w-9 shrink-0 items-center justify-center border-l border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 disabled:pointer-events-none disabled:opacity-40" aria-label="Aumentar" @click="bump(1)">
                <Icon name="plus" :size="14" :stroke-width="2.2" />
            </button>
        </div>
    </FieldWrapper>
</template>
