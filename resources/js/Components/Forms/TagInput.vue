<script setup>
/* Free-text tags: Enter or comma adds, Backspace removes the last. v-model: string[] */
import { ref } from 'vue';
import FieldWrapper from './FieldWrapper.vue';
import Chip from '../UI/Chip.vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: Array, default: () => [] },
    placeholder: { type: String, default: 'Digite e pressione Enter' },
    max: { type: Number, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);
const draft = ref('');

function add(raw = draft.value) {
    const value = raw.trim().replace(/,$/, '').trim();

    if (value && !props.modelValue.includes(value) && (props.max === null || props.modelValue.length < props.max)) {
        emit('update:modelValue', [...props.modelValue, value]);
    }

    draft.value = '';
}

function remove(value) {
    emit('update:modelValue', props.modelValue.filter((item) => item !== value));
}

function onKeydown(event) {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        add();
    } else if (event.key === 'Backspace' && draft.value === '' && props.modelValue.length) {
        remove(props.modelValue.at(-1));
    }
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div class="field-shell flex min-h-10 flex-wrap items-center gap-1 px-2 py-1" :aria-invalid="Boolean(error) || undefined" :aria-disabled="disabled || undefined">
            <Chip v-for="tag in modelValue" :key="tag" removable :disabled="disabled" @remove="remove(tag)">{{ tag }}</Chip>
            <input
                :id="id"
                v-model="draft"
                type="text"
                :disabled="disabled"
                :placeholder="modelValue.length ? '' : placeholder"
                :aria-describedby="describedBy"
                class="min-w-24 flex-1 border-0 bg-transparent px-1 py-1 text-sm text-slate-900 outline-none placeholder:text-slate-400"
                @keydown="onKeydown"
                @blur="add()"
            />
        </div>
    </FieldWrapper>
</template>
