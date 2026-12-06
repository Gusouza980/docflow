<script setup>
/* Edit the commercial terms of a draft or active contract. */
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '../Overlays/Modal.vue';
import Button from '../UI/Button.vue';
import Alert from '../Feedback/Alert.vue';
import CheckboxInput from '../Forms/CheckboxInput.vue';
import CurrencyInput from '../Forms/CurrencyInput.vue';
import DatePicker from '../Forms/DatePicker.vue';
import FormSection from '../Forms/FormSection.vue';
import TextareaInput from '../Forms/TextareaInput.vue';
import { formatBrlFromCents } from '../../lib/money';

const props = defineProps({
    contract: { type: Object, required: true },
});

const emit = defineEmits(['close']);

const isActive = computed(() => props.contract.status === 'active');

const form = useForm({
    amount_cents: props.contract.amount_cents === null ? '' : formatBrlFromCents(props.contract.amount_cents),
    starts_at: props.contract.starts_at_input ?? '',
    ends_at: props.contract.ends_at_input ?? '',
    auto_renew: Boolean(props.contract.auto_renew),
    scope_included: props.contract.scope_included ?? '',
    scope_excluded: props.contract.scope_excluded ?? '',
});

function submit() {
    form.patch(`/plataforma/contracts/${props.contract.id}`, { preserveScroll: true, onSuccess: () => emit('close') });
}
</script>

<template>
    <Modal open persistent size="lg" icon="file-text" :title="`Editar contrato ${contract.code}`" description="Ajuste valor, vigência e escopo. A mensalidade vinculada acompanha as mudanças." @close="emit('close')">
        <form id="contract-edit-form" @submit.prevent="submit">
            <Alert v-if="isActive" tone="info" class="mb-4">A data de início não muda depois que o contrato é ativado, porque define o calendário de cobrança.</Alert>
            <FormSection inline title="Valores e prazo">
                <CurrencyInput id="contract-edit-amount" v-model="form.amount_cents" label="Valor" :error="form.errors.amount_cents" />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <DatePicker id="contract-edit-start" v-model="form.starts_at" label="Início" :disabled="isActive" :clearable="false" :error="form.errors.starts_at" />
                    <DatePicker id="contract-edit-end" v-model="form.ends_at" label="Término" optional :min="form.starts_at" :error="form.errors.ends_at" />
                </div>
                <CheckboxInput v-model="form.auto_renew" label="Renovar automaticamente" />
            </FormSection>
            <FormSection inline title="Escopo" description="Deixe claro o que entra e o que fica de fora.">
                <TextareaInput id="contract-edit-included" v-model="form.scope_included" label="O que está incluso" optional :rows="3" :error="form.errors.scope_included" />
                <TextareaInput id="contract-edit-excluded" v-model="form.scope_excluded" label="O que não está incluso" optional :rows="3" :error="form.errors.scope_excluded" />
            </FormSection>
        </form>
        <template #actions><Button type="submit" form="contract-edit-form" :loading="form.processing">Salvar alterações</Button></template>
    </Modal>
</template>
