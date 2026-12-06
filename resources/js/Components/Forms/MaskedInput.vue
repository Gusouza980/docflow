<script setup>
/*
 * Brazilian document/phone masks. Emits the *formatted* text; the backend
 * strips non-digits. mask: cpf | cnpj | cpf-cnpj | phone | cep
 */
import FieldWrapper from './FieldWrapper.vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: String, default: '' },
    mask: { type: String, default: 'cpf-cnpj' },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

function apply(pattern, digits) {
    let result = '';
    let index = 0;

    for (const char of pattern) {
        if (index >= digits.length) {
            break;
        }

        result += char === '#' ? digits[index++] : char;
    }

    return result;
}

function format(value) {
    const digits = String(value).replace(/\D/g, '');

    switch (props.mask) {
        case 'cpf':
            return apply('###.###.###-##', digits.slice(0, 11));
        case 'cnpj':
            return apply('##.###.###/####-##', digits.slice(0, 14));
        case 'cep':
            return apply('#####-###', digits.slice(0, 8));
        case 'phone':
            return digits.length > 10 ? apply('(##) #####-####', digits.slice(0, 11)) : apply('(##) ####-####', digits.slice(0, 10));
        default:
            return digits.length > 11 ? apply('##.###.###/####-##', digits.slice(0, 14)) : apply('###.###.###-##', digits.slice(0, 11));
    }
}

const placeholders = { cpf: '000.000.000-00', cnpj: '00.000.000/0000-00', cep: '00000-000', phone: '(00) 00000-0000', 'cpf-cnpj': 'CPF ou CNPJ' };

function onInput(event) {
    const formatted = format(event.target.value);

    event.target.value = formatted;
    emit('update:modelValue', formatted);
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <input
            :id="id"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            :value="modelValue"
            :placeholder="placeholders[mask] ?? ''"
            :disabled="disabled"
            :aria-describedby="describedBy"
            :aria-invalid="Boolean(error) || undefined"
            class="field-control tabular-nums"
            @input="onInput"
        />
    </FieldWrapper>
</template>
