<script setup>
import { useForm } from '@inertiajs/vue3';
import Modal from '../Overlays/Modal.vue';
import Button from '../UI/Button.vue';
import CurrencyInput from '../Forms/CurrencyInput.vue';
import TextareaInput from '../Forms/TextareaInput.vue';
import TextInput from '../Forms/TextInput.vue';
import { formatBrlFromCents } from '../../lib/money';

const props = defineProps({
    leadId: { type: Number, required: true },
    proposal: { type: Object, required: true },
});

const emit = defineEmits(['close']);

const form = useForm({
    title: props.proposal.title ?? '',
    amount_cents: props.proposal.amount_cents === null ? '' : formatBrlFromCents(props.proposal.amount_cents),
    notes: props.proposal.notes ?? '',
});

function submit() {
    form.patch(`/plataforma/leads/${props.leadId}/proposals/${props.proposal.id}`, { preserveScroll: true, onSuccess: () => emit('close') });
}
</script>

<template>
    <Modal open persistent size="md" icon="file-text" title="Editar proposta" description="Só propostas em rascunho ou enviadas podem ser alteradas." @close="emit('close')">
        <form id="proposal-edit-form" class="grid grid-cols-1 gap-4" @submit.prevent="submit">
            <TextInput id="proposal-edit-title" v-model="form.title" label="Título" required :error="form.errors.title" />
            <CurrencyInput id="proposal-edit-amount" v-model="form.amount_cents" label="Valor" :error="form.errors.amount_cents" />
            <TextareaInput id="proposal-edit-notes" v-model="form.notes" label="Observações" optional :rows="3" :error="form.errors.notes" />
        </form>
        <template #actions><Button type="submit" form="proposal-edit-form" :loading="form.processing">Salvar proposta</Button></template>
    </Modal>
</template>
