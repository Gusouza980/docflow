<script setup>
/* Create / edit an onboarding template. */
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '../Overlays/Modal.vue';
import Button from '../UI/Button.vue';
import CheckboxInput from '../Forms/CheckboxInput.vue';
import FormSection from '../Forms/FormSection.vue';
import NumberInput from '../Forms/NumberInput.vue';
import TextareaInput from '../Forms/TextareaInput.vue';
import TextInput from '../Forms/TextInput.vue';
import RepeatableList from '../Data/RepeatableList.vue';

const props = defineProps({
    template: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const editing = computed(() => props.template !== null);
const blankItem = () => ({ title: '', description: '', due_in_days: 0 });

const form = useForm({
    name: props.template?.name ?? '',
    description: props.template?.description ?? '',
    is_active: props.template?.is_active ?? true,
    items: props.template
        ? props.template.items.map((item) => ({ title: item.title, description: item.description ?? '', due_in_days: item.due_in_days ?? 0 }))
        : [blankItem()],
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    if (editing.value) {
        form.patch(`/plataforma/onboarding-templates/${props.template.id}`, options);
    } else {
        form.post('/plataforma/onboarding-templates', options);
    }
}
</script>

<template>
    <Modal open persistent size="xl" icon="sparkles" :title="editing ? 'Editar template de onboarding' : 'Novo template de onboarding'" description="As tarefas são criadas automaticamente quando você aplica o template a um cliente." @close="emit('close')">
        <form id="onboarding-form" @submit.prevent="submit">
            <FormSection inline title="Template" description="Nome e finalidade, para a equipe escolher o certo.">
                <TextInput id="onboarding-name" v-model="form.name" label="Nome" placeholder="Ex.: Onboarding contábil" required :error="form.errors.name" />
                <TextareaInput id="onboarding-description" v-model="form.description" label="Descrição" optional :rows="2" :error="form.errors.description" />
                <CheckboxInput v-model="form.is_active" label="Template ativo" />
            </FormSection>
            <FormSection inline title="Tarefas iniciais" description="O prazo conta em dias a partir da data em que o onboarding é aplicado.">
                <RepeatableList v-model="form.items" :create-item="blankItem" :errors="form.errors" error-path="items" :min="1" item-label="Tarefa" add-label="Adicionar tarefa">
                    <template #row="{ item, index, errors }">
                        <div class="grid grid-cols-1 gap-3">
                            <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_11rem]">
                                <TextInput :id="`onboarding-item-title-${index}`" v-model="item.title" label="Tarefa" required :error="errors.title" />
                                <NumberInput :id="`onboarding-item-due-${index}`" v-model="item.due_in_days" label="Prazo" suffix="dias" :min="0" :max="3650" :error="errors.due_in_days" />
                            </div>
                            <TextareaInput :id="`onboarding-item-description-${index}`" v-model="item.description" label="Descrição" optional :rows="1" :error="errors.description" />
                        </div>
                    </template>
                </RepeatableList>
            </FormSection>
        </form>
        <template #footer-start><span class="tabular-nums">{{ form.items.length }} {{ form.items.length === 1 ? 'tarefa' : 'tarefas' }}</span></template>
        <template #actions><Button type="submit" form="onboarding-form" :loading="form.processing">{{ editing ? 'Salvar alterações' : 'Salvar template' }}</Button></template>
    </Modal>
</template>
