<script setup>
/* Date + time. v-model is 'YYYY-MM-DDTHH:mm' (what <input type="datetime-local"> used to send). */
import { computed } from 'vue';
import FieldWrapper from './FieldWrapper.vue';
import DatePicker from './DatePicker.vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: String, default: '' },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    defaultTime: { type: String, default: '09:00' },
});

const emit = defineEmits(['update:modelValue']);

const datePart = computed(() => props.modelValue?.slice(0, 10) ?? '');
const timePart = computed(() => props.modelValue?.slice(11, 16) ?? '');

function setDate(date) {
    emit('update:modelValue', date ? `${date}T${timePart.value || props.defaultTime}` : '');
}

function onTime(event) {
    const digits = event.target.value.replace(/\D/g, '').slice(0, 4);
    const masked = digits.length > 2 ? `${digits.slice(0, 2)}:${digits.slice(2)}` : digits;

    event.target.value = masked;

    if (/^([01]\d|2[0-3]):[0-5]\d$/.test(masked) && datePart.value) {
        emit('update:modelValue', `${datePart.value}T${masked}`);
    }
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional">
        <div class="grid grid-cols-[1fr_6.5rem] gap-2">
            <DatePicker :id="id" :model-value="datePart" :disabled="disabled" :clearable="!required" :error="error ? ' ' : null" @update:model-value="setDate" />
            <input
                :id="`${id}-time`"
                type="text"
                inputmode="numeric"
                maxlength="5"
                placeholder="hh:mm"
                :value="timePart"
                :disabled="disabled || !datePart"
                :aria-label="`${label ?? 'Data'}: horário`"
                :aria-invalid="Boolean(error) || undefined"
                class="field-control text-center tabular-nums"
                @input="onTime"
            />
        </div>
    </FieldWrapper>
</template>
