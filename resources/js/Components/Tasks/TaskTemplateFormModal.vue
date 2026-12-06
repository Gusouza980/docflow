<script setup>
/* Create / edit a task template. One component for both modes. */
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '../Overlays/Modal.vue';
import Button from '../UI/Button.vue';
import FormSection from '../Forms/FormSection.vue';
import TextInput from '../Forms/TextInput.vue';
import TextareaInput from '../Forms/TextareaInput.vue';
import NumberInput from '../Forms/NumberInput.vue';
import SegmentedControl from '../Forms/SegmentedControl.vue';
import ToggleSwitch from '../Forms/ToggleSwitch.vue';
import RepeatableList from '../Data/RepeatableList.vue';

const props = defineProps({
    template: { type: Object, default: null },
    priorities: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const editing = computed(() => props.template !== null);
const priorityOptions = computed(() => props.priorities.map((option) => ({ ...option, tone: option.value === 'critical' ? 'danger' : option.value === 'high' ? 'warning' : undefined })));

const blankItem = (priority) => ({ title: '', description: '', due_in_days: 0, priority });

const form = useForm({
    name: props.template?.name ?? '',
    description: props.template?.description ?? '',
    priority: props.template?.priority ?? 'normal',
    is_active: props.template?.is_active ?? true,
    items: props.template
        ? props.template.items.map((item) => ({
            title: item.title,
            description: item.description ?? '',
            due_in_days: item.due_in_days ?? 0,
            priority: item.priority ?? props.template.priority ?? 'normal',
        }))
        : [blankItem('normal')],
});

const lastDeadline = computed(() => Math.max(0, ...form.items.map((item) => Number(item.due_in_days) || 0)));

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    if (editing.value) {
        form.patch(`/plataforma/task-templates/${props.template.id}`, options);
    } else {
        form.post('/plataforma/task-templates', options);
    }
}
</script>

<template>
    <Modal
        open
        persistent
        size="xl"
        icon="copy"
        :title="editing ? 'Editar modelo de tarefas' : 'Novo modelo de tarefas'"
        description="Monte a sequência de tarefas e defina o prazo de cada uma em dias a partir da data base."
        @close="emit('close')"
    >
        <form id="task-template-form" @submit.prevent="submit">
            <FormSection inline title="Informações" description="Como o modelo aparece para a equipe na hora de criar tarefas.">
                <TextInput id="template-name" v-model="form.name" label="Nome do modelo" placeholder="Ex.: Onboarding de cliente" required :error="form.errors.name" />
                <TextareaInput id="template-description" v-model="form.description" label="Descrição" optional :rows="2" placeholder="Quando usar este modelo" :error="form.errors.description" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <SegmentedControl id="template-priority" v-model="form.priority" label="Prioridade padrão" :options="priorityOptions" :error="form.errors.priority" />
                    <ToggleSwitch v-model="form.is_active" label="Modelo ativo" description="Modelos inativos não aparecem para uso." />
                </div>
            </FormSection>

            <FormSection inline title="Tarefas do modelo" description="Arraste pela alça para mudar a ordem. O prazo conta a partir da data base escolhida ao usar o modelo.">
                <RepeatableList
                    v-model="form.items"
                    :create-item="() => blankItem(form.priority)"
                    :errors="form.errors"
                    error-path="items"
                    :min="1"
                    item-label="Tarefa"
                    add-label="Adicionar tarefa"
                >
                    <template #row="{ item, index, errors }">
                        <div class="grid grid-cols-1 gap-3">
                            <TextInput :id="`template-item-title-${index}`" v-model="item.title" label="Título da tarefa" placeholder="Ex.: Coletar documentos iniciais" required :error="errors.title" />
                            <div class="grid gap-3 sm:grid-cols-[11rem_minmax(0,1fr)]">
                                <NumberInput :id="`template-item-due-${index}`" v-model="item.due_in_days" label="Prazo" suffix="dias" :min="0" :max="3650" :error="errors.due_in_days" />
                                <SegmentedControl :id="`template-item-priority-${index}`" v-model="item.priority" label="Prioridade" size="sm" :options="priorityOptions" :error="errors.priority" />
                            </div>
                            <TextareaInput :id="`template-item-description-${index}`" v-model="item.description" label="Descrição" optional :rows="1" placeholder="Detalhes para quem vai executar" :error="errors.description" />
                        </div>
                    </template>
                </RepeatableList>
            </FormSection>
        </form>

        <template #footer-start>
            <span class="tabular-nums">{{ form.items.length }} {{ form.items.length === 1 ? 'tarefa' : 'tarefas' }} · última vence em D+{{ lastDeadline }}</span>
        </template>
        <template #actions>
            <Button type="submit" form="task-template-form" :loading="form.processing">{{ editing ? 'Salvar alterações' : 'Criar modelo' }}</Button>
        </template>
    </Modal>
</template>
