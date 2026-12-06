<script setup>
import FieldWrapper from './FieldWrapper.vue';
import Icon from '../Icons/Icon.vue';

defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    type: { type: String, default: 'text' },
    modelValue: { type: [String, Number], default: '' },
    placeholder: { type: String, default: '' },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
    /** Leading icon name (see Icon.vue). */
    icon: { type: String, default: null },
    /** Static text before/after the value, e.g. "R$" or "dias". */
    prefix: { type: String, default: null },
    suffix: { type: String, default: null },
    autocomplete: { type: String, default: null },
    maxlength: { type: [Number, String], default: null },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div class="field-shell flex min-h-10 items-center gap-2" :aria-invalid="Boolean(error) || undefined" :aria-disabled="disabled || undefined">
            <span v-if="icon" class="pl-3 text-slate-400"><Icon :name="icon" :size="16" /></span>
            <span v-else-if="prefix" class="self-stretch border-r border-slate-200 bg-slate-50 px-3 text-sm leading-10 font-medium text-slate-500 rounded-l-[inherit]">{{ prefix }}</span>
            <input
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :aria-describedby="describedBy"
                :aria-invalid="Boolean(error) || undefined"
                :disabled="disabled"
                :readonly="readonly"
                :autocomplete="autocomplete"
                :maxlength="maxlength"
                :class="['min-w-0 flex-1 border-0 bg-transparent py-2 text-sm text-slate-900 outline-none placeholder:text-slate-400 disabled:cursor-not-allowed', icon || prefix ? 'pl-0' : 'pl-3', suffix ? 'pr-0' : 'pr-3']"
                @input="$emit('update:modelValue', $event.target.value)"
            />
            <span v-if="suffix" class="self-stretch border-l border-slate-200 bg-slate-50 px-3 text-sm leading-10 font-medium text-slate-500 rounded-r-[inherit]">{{ suffix }}</span>
        </div>
    </FieldWrapper>
</template>
