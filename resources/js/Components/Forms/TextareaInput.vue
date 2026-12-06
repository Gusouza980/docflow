<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import FieldWrapper from './FieldWrapper.vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: String, default: '' },
    rows: { type: Number, default: 3 },
    maxRows: { type: Number, default: 10 },
    placeholder: { type: String, default: '' },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    maxlength: { type: Number, default: null },
    /** Grow with the content up to `maxRows`. */
    autosize: { type: Boolean, default: true },
    hideLabel: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const element = ref(null);

function resize() {
    const textarea = element.value;

    if (!props.autosize || !textarea) {
        return;
    }

    textarea.style.height = 'auto';

    const lineHeight = parseFloat(getComputedStyle(textarea).lineHeight) || 20;
    const max = lineHeight * props.maxRows + 16;

    textarea.style.height = `${Math.min(textarea.scrollHeight + 2, max)}px`;
    textarea.style.overflowY = textarea.scrollHeight > max ? 'auto' : 'hidden';
}

onMounted(resize);
watch(() => props.modelValue, () => nextTick(resize));
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <textarea
            :id="id"
            ref="element"
            :rows="rows"
            :value="modelValue"
            :placeholder="placeholder"
            :maxlength="maxlength"
            :disabled="disabled"
            :aria-describedby="describedBy"
            :aria-invalid="Boolean(error) || undefined"
            class="field-control resize-none leading-6"
            @input="$emit('update:modelValue', $event.target.value)"
        />
        <p v-if="maxlength" class="text-right text-xs tabular-nums text-slate-400">{{ modelValue.length }}/{{ maxlength }}</p>
    </FieldWrapper>
</template>
