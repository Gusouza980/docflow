<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import Alert from '../../Components/Feedback/Alert.vue';
import DataTable from '../../Components/Data/DataTable.vue';
import Pagination from '../../Components/Data/Pagination.vue';
import Modal from '../../Components/Overlays/Modal.vue';
import Button from '../../Components/UI/Button.vue';
import StatusPill from '../../Components/UI/StatusPill.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import DatePicker from '../../Components/Forms/DatePicker.vue';
import Select from '../../Components/Forms/Select.vue';
import TextareaInput from '../../Components/Forms/TextareaInput.vue';
import FormSection from '../../Components/Forms/FormSection.vue';
import RepeatableList from '../../Components/Data/RepeatableList.vue';
import PageHeader from '../../Components/Layout/PageHeader.vue';
import { toISO } from '../../lib/date';
import DisplayDate from '../../Components/UI/DisplayDate.vue';

const props = defineProps({
    documentRequests: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, required: true },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const createModalOpen = ref(false);
const withEmpty = (items, label = 'Todos') => [{ value: '', label }, ...items];
const statusOptions = [
    { value: '', label: 'Todos' },
    { value: 'pending', label: 'Pendente' },
    { value: 'completed', label: 'Concluída' },
    { value: 'cancelled', label: 'Cancelada' },
];
const booleanOptions = [
    { value: '', label: 'Todas' },
    { value: '1', label: 'Atrasadas' },
];
const columns = [
    { key: 'title', label: 'Solicitação' },
    { key: 'status', label: 'Status' },
    { key: 'client', label: 'Cliente' },
    { key: 'progress', label: 'Progresso' },
    { key: 'due_at', label: 'Prazo' },
    { key: 'actions', label: '' },
];

const filterForm = useForm({
    client_id: props.filters.client_id ?? '',
    status: props.filters.status ?? '',
    overdue: props.filters.overdue ? '1' : '',
});

const createForm = useForm({
    client_id: '',
    title: '',
    instructions: '',
    due_at: '',
    items: [
        { document_category_id: '', title: '', instructions: '', due_at: '' },
    ],
});

function applyFilters() {
    router.get('/plataforma/document-requests', filterForm.data(), { preserveState: true, preserveScroll: true });
}

function clearFilters() {
    filterForm.client_id = '';
    filterForm.status = '';
    filterForm.overdue = '';
    applyFilters();
}

const today = toISO(new Date());
const blankItem = () => ({ document_category_id: '', title: '', instructions: '', due_at: '' });

function submitCreate() {
    createForm.post('/plataforma/document-requests', {
        preserveScroll: true,
        onSuccess: () => createModalOpen.value = false,
    });
}
</script>

<template>
    <Head title="Solicitações de documentos" />
    <AppLayout title="Solicitações" active-nav="document-requests" :breadcrumbs="[{ label: 'Solicitações' }]">
        <div class="grid gap-4">
            <Alert v-if="page.props.flash?.status" tone="success">{{ page.props.flash.status }}</Alert>
            <Alert v-if="page.props.flash?.error" tone="danger">{{ page.props.flash.error }}</Alert>

            <DataTable :columns="columns" :rows="documentRequests.data" empty-title="Nenhuma solicitação encontrada">
                <template #toolbar>
                    <div class="grid gap-3 border-b border-slate-200 px-4 py-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-950">Solicitações aos clientes</h2>
                                <p class="mt-1 text-xs text-slate-500">Acompanhe pendências, recebimentos, aprovações e recusas.</p>
                            </div>
                            <Button v-if="can.create" size="sm" @click="createModalOpen = true">Nova solicitação</Button>
                        </div>
                        <form class="grid gap-3 md:grid-cols-3" @submit.prevent="applyFilters">
                            <Select id="request-client" v-model="filterForm.client_id" label="Cliente" :options="withEmpty(options.clients)" />
                            <Select id="request-status" v-model="filterForm.status" label="Status" :options="statusOptions" />
                            <Select id="request-overdue" v-model="filterForm.overdue" label="Prazo" :options="booleanOptions" />
                            <div class="flex items-end gap-2 md:col-span-3">
                                <Button type="submit" variant="secondary">Filtrar</Button>
                                <Button variant="ghost" @click="clearFilters">Limpar</Button>
                            </div>
                        </form>
                    </div>
                </template>

                <template #cell-title="{ row }">
                    <Link :href="row.href" class="font-semibold text-slate-950 hover:text-blue-700">{{ row.title }}</Link>
                    <p class="mt-1 text-xs text-slate-500">{{ row.instructions || 'Sem instruções' }}</p>
                </template>
                <template #cell-status="{ row }"><StatusPill :status="row.status" /></template>
                <template #cell-client="{ row }">{{ row.client.name }}</template>
                <template #cell-due_at="{ row }"><DisplayDate :value="row.due_at" fallback="Sem prazo" /></template>
                <template #cell-progress="{ row }">{{ row.approved_items_count }}/{{ row.items_count }} aprovados</template>
                <template #cell-actions="{ row }">
                    <div class="flex justify-end">
                        <Link :href="row.href" class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[13px] font-semibold text-slate-800 hover:bg-slate-50">Abrir</Link>
                    </div>
                </template>
            </DataTable>

            <Pagination :current-page="documentRequests.meta.current_page" :total-pages="documentRequests.meta.last_page" :per-page="documentRequests.meta.per_page" />
        </div>

        <Modal v-if="createModalOpen" persistent open size="xl" icon="inbox" title="Nova solicitação" description="Defina os documentos que o cliente precisa enviar. Ele acompanha e envia tudo pelo portal." @close="createModalOpen = false">
            <form id="create-document-request-form" @submit.prevent="submitCreate">
                <FormSection inline title="Solicitação" description="Quem recebe o pedido e até quando.">
                    <Select id="create-request-client" v-model="createForm.client_id" label="Cliente" required placeholder="Selecione o cliente" search-placeholder="Buscar cliente…" :options="options.clients" :error="createForm.errors.client_id" />
                    <TextInput id="create-request-title" v-model="createForm.title" label="Título" placeholder="Ex.: Documentos para abertura de empresa" required :error="createForm.errors.title" />
                    <TextareaInput id="create-request-instructions" v-model="createForm.instructions" label="Instruções gerais" optional :rows="2" :error="createForm.errors.instructions" />
                    <DatePicker id="create-request-due" v-model="createForm.due_at" label="Prazo geral" optional :min="today" :error="createForm.errors.due_at" />
                </FormSection>

                <FormSection inline title="Documentos solicitados" description="Cada item vira uma pendência no portal do cliente, com status próprio.">
                    <RepeatableList v-model="createForm.items" :create-item="blankItem" :errors="createForm.errors" error-path="items" :min="1" item-label="Documento" add-label="Adicionar documento">
                        <template #row="{ item, index, errors }">
                            <div class="grid grid-cols-1 gap-3">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <TextInput :id="`request-item-title-${index}`" v-model="item.title" label="Documento" placeholder="Ex.: Contrato social" required :error="errors.title" />
                                    <Select :id="`request-item-category-${index}`" v-model="item.document_category_id" label="Categoria" optional :options="options.categories" placeholder="Sem categoria" :error="errors.document_category_id" />
                                </div>
                                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                                    <TextareaInput :id="`request-item-instructions-${index}`" v-model="item.instructions" label="Instruções" optional :rows="1" placeholder="Como o cliente deve enviar" :error="errors.instructions" />
                                    <DatePicker :id="`request-item-due-${index}`" v-model="item.due_at" label="Prazo do item" optional :min="today" :error="errors.due_at" />
                                </div>
                            </div>
                        </template>
                    </RepeatableList>
                </FormSection>
            </form>
            <template #footer-start><span class="tabular-nums">{{ createForm.items.length }} {{ createForm.items.length === 1 ? 'documento' : 'documentos' }}</span></template>
            <template #actions><Button type="submit" form="create-document-request-form" :loading="createForm.processing">Criar solicitação</Button></template>
        </Modal>
    </AppLayout>
</template>
