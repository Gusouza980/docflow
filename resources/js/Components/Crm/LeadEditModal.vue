<script setup>
/* Edit contact data of a lead. The funnel stage has its own control. */
import { useForm } from '@inertiajs/vue3';
import Modal from '../Overlays/Modal.vue';
import Button from '../UI/Button.vue';
import CurrencyInput from '../Forms/CurrencyInput.vue';
import MaskedInput from '../Forms/MaskedInput.vue';
import Select from '../Forms/Select.vue';
import TextInput from '../Forms/TextInput.vue';
import { formatBrlFromCents } from '../../lib/money';

const props = defineProps({
    lead: { type: Object, required: true },
    origins: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = useForm({
    name: props.lead.name ?? '',
    email: props.lead.email ?? '',
    phone: props.lead.phone ?? '',
    origin: props.lead.origin ?? '',
    estimated_value_cents: props.lead.estimated_value_cents === null ? '' : formatBrlFromCents(props.lead.estimated_value_cents),
    service_interest: props.lead.service_interest ?? '',
});

function submit() {
    form.patch(`/plataforma/leads/${props.lead.id}`, { preserveScroll: true, onSuccess: () => emit('close') });
}
</script>

<template>
    <Modal open persistent size="md" icon="user" title="Editar lead" @close="emit('close')">
        <form id="lead-edit-form" class="grid grid-cols-1 gap-4" @submit.prevent="submit">
            <TextInput id="lead-edit-name" v-model="form.name" label="Nome" required :error="form.errors.name" />
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <TextInput id="lead-edit-email" v-model="form.email" type="email" label="E-mail" icon="mail" optional :error="form.errors.email" />
                <MaskedInput id="lead-edit-phone" v-model="form.phone" mask="phone" label="Telefone" optional :error="form.errors.phone" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Select id="lead-edit-origin" v-model="form.origin" label="Origem" clearable placeholder="Selecione" :options="origins" :error="form.errors.origin" />
                <CurrencyInput id="lead-edit-value" v-model="form.estimated_value_cents" label="Valor estimado" :error="form.errors.estimated_value_cents" />
            </div>
            <TextInput id="lead-edit-interest" v-model="form.service_interest" label="Interesse" optional :error="form.errors.service_interest" />
        </form>
        <template #actions><Button type="submit" form="lead-edit-form" :loading="form.processing">Salvar alterações</Button></template>
    </Modal>
</template>
