<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import Alert from '../../Components/Feedback/Alert.vue';
import Button from '../../Components/UI/Button.vue';
import Modal from '../../Components/Overlays/Modal.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import TextareaInput from '../../Components/Forms/TextareaInput.vue';
import Select from '../../Components/Forms/Select.vue';
import CheckboxInput from '../../Components/Forms/CheckboxInput.vue';
import FormSection from '../../Components/Forms/FormSection.vue';
import NumberInput from '../../Components/Forms/NumberInput.vue';
import RepeatableList from '../../Components/Data/RepeatableList.vue';
import DataTable from '../../Components/Data/DataTable.vue';

const props = defineProps({
    templates: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const createOpen = ref(false);
const startOpen = ref(false);
const selectedTemplate = ref(null);

const columns = [
    { key: 'name', label: 'Template' },
    { key: 'items', label: 'Itens' },
    { key: 'actions', label: '' },
];

const createForm = useForm({
    name: '',
    description: '',
    is_active: true,
    items: [{ title: '', description: '', due_in_days: 0 }],
});

const startForm = useForm({
    client_id: '',
});

const clientOptions = props.clients.map((client) => ({ value: client.id, label: client.display_name }));

const blankItem = () => ({ title: '', description: '', due_in_days: 0 });

function submitCreate() {
    createForm.post('/plataforma/onboarding-templates', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
            createForm.items = [{ title: '', description: '', due_in_days: 0 }];
        },
    });
}

function openStart(template) {
    selectedTemplate.value = template;
    startForm.reset();
    startOpen.value = true;
}

function submitStart() {
    startForm.post(`/plataforma/onboarding-templates/${selectedTemplate.value.id}/start`, {
        preserveScroll: true,
        onSuccess: () => {
            startOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Onboarding" />
    <AppLayout title="Onboarding" active-nav="onboarding-templates" :breadcrumbs="[{ label: 'Onboarding' }]">
        <div class="grid gap-4">
            <Alert v-if="page.props.flash?.status" tone="success">{{ page.props.flash.status }}</Alert>
            <Alert v-if="page.props.flash?.error" tone="danger">{{ page.props.flash.error }}</Alert>

            <DataTable :columns="columns" :rows="templates" empty-title="Nenhum template de onboarding">
                <template #toolbar>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-950">Templates de onboarding</h2>
                            <p class="mt-1 text-xs text-slate-500">Gere tarefas iniciais ao fechar um cliente.</p>
                        </div>
                        <Button v-if="can.manage" size="sm" @click="createOpen = true">Novo template</Button>
                    </div>
                </template>
                <template #cell-name="{ row }">
                    <div>
                        <p class="font-semibold text-slate-950">{{ row.name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ row.description || 'Sem descrição' }}</p>
                    </div>
                </template>
                <template #cell-items="{ row }">{{ row.items.length }} itens</template>
                <template #cell-actions="{ row }">
                    <Button size="sm" variant="secondary" @click="openStart(row)">Aplicar</Button>
                </template>
            </DataTable>
        </div>

        <Modal v-if="createOpen" persistent open size="xl" icon="sparkles" title="Novo template de onboarding" description="As tarefas são criadas automaticamente quando você aplica o template a um cliente." @close="createOpen = false">
            <form id="onboarding-form" @submit.prevent="submitCreate">
                <FormSection inline title="Template" description="Nome e finalidade, para a equipe escolher o certo.">
                    <TextInput id="onboarding-name" v-model="createForm.name" label="Nome" placeholder="Ex.: Onboarding contábil" required :error="createForm.errors.name" />
                    <TextareaInput id="onboarding-description" v-model="createForm.description" label="Descrição" optional :rows="2" :error="createForm.errors.description" />
                    <CheckboxInput v-model="createForm.is_active" label="Template ativo" />
                </FormSection>
                <FormSection inline title="Tarefas iniciais" description="O prazo conta em dias a partir da data em que o onboarding é aplicado.">
                    <RepeatableList v-model="createForm.items" :create-item="blankItem" :errors="createForm.errors" error-path="items" :min="1" item-label="Tarefa" add-label="Adicionar tarefa">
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
            <template #footer-start><span class="tabular-nums">{{ createForm.items.length }} {{ createForm.items.length === 1 ? 'tarefa' : 'tarefas' }}</span></template>
            <template #actions><Button type="submit" form="onboarding-form" :loading="createForm.processing">Salvar template</Button></template>
        </Modal>

        <Modal v-if="startOpen" persistent open size="sm" icon="users" title="Aplicar onboarding" :description="selectedTemplate ? `Cria as tarefas de “${selectedTemplate.name}” para o cliente.` : null" @close="startOpen = false">
            <form id="onboarding-start-form" @submit.prevent="submitStart">
                <Select id="onboarding-client" v-model="startForm.client_id" label="Cliente" required placeholder="Selecione o cliente" search-placeholder="Buscar cliente…" :options="clientOptions" :error="startForm.errors.client_id" />
            </form>
            <template #actions><Button type="submit" form="onboarding-start-form" :loading="startForm.processing">Criar tarefas</Button></template>
        </Modal>
    </AppLayout>
</template>
