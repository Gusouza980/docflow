<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import Button from '../../Components/UI/Button.vue';
import DropdownMenu from '../../Components/Overlays/DropdownMenu.vue';
import OnboardingTemplateFormModal from '../../Components/Crm/OnboardingTemplateFormModal.vue';
import { useConfirmedVisit } from '../../composables/useConfirm';
import Modal from '../../Components/Overlays/Modal.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import TextareaInput from '../../Components/Forms/TextareaInput.vue';
import Select from '../../Components/Forms/Select.vue';
import DataTable from '../../Components/Data/DataTable.vue';
import PageHeader from '../../Components/Layout/PageHeader.vue';

const props = defineProps({
    templates: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const confirmVisit = useConfirmedVisit();
const formTarget = ref(null);
const startOpen = ref(false);
const selectedTemplate = ref(null);

const columns = [
    { key: 'name', label: 'Template' },
    { key: 'items', label: 'Itens' },
    { key: 'actions', label: '' },
];

const startForm = useForm({
    client_id: '',
});

const clientOptions = props.clients.map((client) => ({ value: client.id, label: client.display_name }));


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

            <PageHeader description="Gere tarefas iniciais ao fechar um cliente.">
                <Button v-if="can.manage" @click="formTarget = 'new'">Novo template</Button>
            </PageHeader>
            <DataTable :columns="columns" :rows="templates" empty-title="Nenhum template de onboarding">
                
                <template #cell-name="{ row }">
                    <div>
                        <p class="font-semibold text-slate-950">{{ row.name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ row.description || 'Sem descrição' }}</p>
                    </div>
                </template>
                <template #cell-items="{ row }">{{ row.items.length }} itens</template>
                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <Button size="sm" variant="secondary" @click="openStart(row)">Aplicar</Button>
                        <DropdownMenu
                            icon-only
                            :items="[
                                { label: 'Editar template', icon: 'edit', onClick: () => (formTarget = row) },
                                { separator: true },
                                { label: 'Excluir template', icon: 'trash', danger: true, onClick: () => confirmVisit(`/plataforma/onboarding-templates/${row.id}`, { method: 'delete', title: `Excluir “${row.name}”?`, message: 'Clientes que já passaram por este onboarding não são afetados.', confirmLabel: 'Excluir', tone: 'danger' }) },
                            ]"
                        />
                    </div>
                </template>
            </DataTable>
        </div>

        <OnboardingTemplateFormModal v-if="formTarget" :key="formTarget === 'new' ? 'new' : formTarget.id" :template="formTarget === 'new' ? null : formTarget" @close="formTarget = null" />

        <Modal v-if="startOpen" persistent open size="sm" icon="users" title="Aplicar onboarding" :description="selectedTemplate ? `Cria as tarefas de “${selectedTemplate.name}” para o cliente.` : null" @close="startOpen = false">
            <form id="onboarding-start-form" @submit.prevent="submitStart">
                <Select id="onboarding-client" v-model="startForm.client_id" label="Cliente" required placeholder="Selecione o cliente" search-placeholder="Buscar cliente…" :options="clientOptions" :error="startForm.errors.client_id" />
            </form>
            <template #actions><Button type="submit" form="onboarding-start-form" :loading="startForm.processing">Criar tarefas</Button></template>
        </Modal>
    </AppLayout>
</template>
