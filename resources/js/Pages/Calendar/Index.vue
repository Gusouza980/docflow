<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import DataTable from '../../Components/Data/DataTable.vue';
import Pagination from '../../Components/Data/Pagination.vue';
import FormSection from '../../Components/Forms/FormSection.vue';
import DateTimePicker from '../../Components/Forms/DateTimePicker.vue';
import RepeatableList from '../../Components/Data/RepeatableList.vue';
import Modal from '../../Components/Overlays/Modal.vue';
import Button from '../../Components/UI/Button.vue';
import Badge from '../../Components/UI/Badge.vue';
import StatusPill from '../../Components/UI/StatusPill.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import TextareaInput from '../../Components/Forms/TextareaInput.vue';
import DatePicker from '../../Components/Forms/DatePicker.vue';
import Select from '../../Components/Forms/Select.vue';
import DisplayDate from '../../Components/UI/DisplayDate.vue';
import PageHeader from '../../Components/Layout/PageHeader.vue';
import { useConfirmedVisit } from '../../composables/useConfirm';
import DropdownMenu from '../../Components/Overlays/DropdownMenu.vue';

const confirmVisit = useConfirmedVisit();
const props = defineProps({
    events: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, required: true },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const createModalOpen = ref(false);
const notesModalOpen = ref(false);
const selectedEvent = ref(null);
const withEmpty = (items, label = 'Todos') => [{ value: '', label }, ...items];
const typeOptions = computed(() => withEmpty(props.options.types ?? []));
const strictTypeOptions = computed(() => props.options.types ?? []);
const columns = [
    { key: 'title', label: 'Evento' },
    { key: 'status', label: 'Status' },
    { key: 'type', label: 'Tipo' },
    { key: 'starts_at', label: 'Início' },
    { key: 'participants', label: 'Participantes' },
    { key: 'actions', label: '' },
];
const filterForm = useForm({
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    type: props.filters.type ?? '',
    client_id: props.filters.client_id ?? '',
});
const createForm = useForm({
    client_id: '',
    title: '',
    description: '',
    type: 'meeting',
    starts_at: '',
    ends_at: '',
    location: '',
    participants: [],
});
const notesForm = useForm({
    notes: '',
    tasks: [],
});

function applyFilters() {
    router.get('/plataforma/calendar', filterForm.data(), { preserveState: true, preserveScroll: true });
}

const blankParticipant = () => ({ organization_member_id: '', external_name: '', external_email: '' });
const blankNoteTask = () => ({ title: '', assigned_to_member_id: '', due_at: '', priority: 'normal' });

function submitCreate() {
    createForm.post('/plataforma/calendar-events', { preserveScroll: true, onSuccess: () => createModalOpen.value = false });
}

function openNotes(event) {
    selectedEvent.value = event;
    notesForm.reset();
    notesModalOpen.value = true;
}

function submitNotes() {
    notesForm.post(`/plataforma/calendar-events/${selectedEvent.value.id}/notes`, { preserveScroll: true, onSuccess: () => notesModalOpen.value = false });
}
</script>

<template>
    <Head title="Agenda" />
    <AppLayout title="Agenda" active-nav="calendar" :breadcrumbs="[{ label: 'Agenda' }]">
        <div class="grid gap-4">
            <PageHeader description="Agenda operacional com participantes, clientes e atas.">
                <Button v-if="can.create" @click="createModalOpen = true">Novo evento</Button>
            </PageHeader>
            <DataTable :columns="columns" :rows="events.data" empty-title="Nenhum evento encontrado">
                <template #toolbar>
                    <div class="grid gap-3 border-b border-slate-200 px-4 py-3">
                        
                        <form class="grid gap-3 md:grid-cols-4" @submit.prevent="applyFilters"><DatePicker id="calendar-from" v-model="filterForm.from" label="De" /><DatePicker id="calendar-to" v-model="filterForm.to" label="Até" /><Select id="calendar-type" v-model="filterForm.type" label="Tipo" :options="typeOptions" /><Select id="calendar-client" v-model="filterForm.client_id" label="Cliente" :options="withEmpty(options.clients)" /><div class="flex items-end gap-2 md:col-span-4"><Button type="submit" variant="secondary">Filtrar</Button></div></form>
                    </div>
                </template>
                <template #cell-title="{ row }"><div class="min-w-64"><p class="font-semibold text-slate-950">{{ row.title }}</p><p class="mt-1 text-xs text-slate-500">{{ row.client?.name ?? 'Sem cliente' }} · {{ row.location || 'Sem local' }}</p></div></template>
                <template #cell-status="{ row }"><StatusPill :status="row.status" /></template>
                <template #cell-type="{ row }"><Badge tone="secondary">{{ row.type_label }}</Badge></template>
                <template #cell-starts_at="{ row }"><DisplayDate :value="row.starts_at" mode="datetime" fallback="Sem data" /></template>
                <template #cell-participants="{ row }">{{ row.participants.length }}</template>
                <template #cell-actions="{ row }"><div class="flex justify-end"><Button size="sm" variant="secondary" @click="openNotes(row)">Ata</Button><DropdownMenu v-if="!(['cancelled', 'done'].includes(row.status))" icon-only :items="[{ label: 'Cancelar evento', icon: 'x-circle', danger: true, onClick: () => confirmVisit(`/plataforma/calendar-events/${row.id}/cancel`, { method: 'patch', title: `Cancelar “${row.title}”?`, message: 'Os participantes deixam de ver o evento ativo na agenda.', confirmLabel: 'Cancelar evento', cancelLabel: 'Manter', tone: 'danger' }) }]" /></div></template>
            </DataTable>
            <Pagination :current-page="events.meta.current_page" :total-pages="events.meta.last_page" :per-page="events.meta.per_page" />
        </div>

        <Modal v-if="createModalOpen" persistent open size="xl" icon="calendar" title="Novo evento" description="Reunião, audiência ou compromisso. Participantes internos recebem aviso no sino." @close="createModalOpen = false">
            <form id="event-form" @submit.prevent="submitCreate">
                <FormSection inline title="Evento" description="O que é e com quem.">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Select id="event-client" v-model="createForm.client_id" label="Cliente" optional :options="withEmpty(options.clients, 'Sem cliente')" search-placeholder="Buscar cliente…" :error="createForm.errors.client_id" />
                        <Select id="event-type" v-model="createForm.type" label="Tipo" required :options="strictTypeOptions" :error="createForm.errors.type" />
                    </div>
                    <TextInput id="event-title" v-model="createForm.title" label="Título" required :error="createForm.errors.title" />
                    <TextareaInput id="event-description" v-model="createForm.description" label="Descrição" optional :rows="2" :error="createForm.errors.description" />
                </FormSection>
                <FormSection inline title="Quando e onde">
                    <div class="grid gap-4 xl:grid-cols-2">
                        <DateTimePicker id="event-starts" v-model="createForm.starts_at" label="Início" required :error="createForm.errors.starts_at" />
                        <DateTimePicker id="event-ends" v-model="createForm.ends_at" label="Fim" optional :error="createForm.errors.ends_at" />
                    </div>
                    <TextInput id="event-location" v-model="createForm.location" label="Local" icon="building" optional placeholder="Endereço ou link da reunião" :error="createForm.errors.location" />
                </FormSection>
                <FormSection inline title="Participantes" description="Da equipe ou externos. Deixe o membro em branco para informar nome e e-mail.">
                    <RepeatableList v-model="createForm.participants" :create-item="blankParticipant" :errors="createForm.errors" error-path="participants" item-label="Participante" add-label="Adicionar participante" :reorderable="false" empty-title="Sem participantes" empty-description="Adicione quem vai estar no evento.">
                        <template #row="{ item, index, errors }">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <Select :id="`participant-member-${index}`" v-model="item.organization_member_id" label="Membro" :options="withEmpty(options.members, 'Externo')" :error="errors.organization_member_id" />
                                <TextInput :id="`participant-name-${index}`" v-model="item.external_name" label="Nome" :disabled="Boolean(item.organization_member_id)" :error="errors.external_name" />
                                <TextInput :id="`participant-email-${index}`" v-model="item.external_email" type="email" label="E-mail" :disabled="Boolean(item.organization_member_id)" :error="errors.external_email" />
                            </div>
                        </template>
                    </RepeatableList>
                </FormSection>
            </form>
            <template #actions><Button type="submit" form="event-form" :loading="createForm.processing">Criar evento</Button></template>
        </Modal>

        <Modal v-if="notesModalOpen" persistent open size="lg" icon="file-text" title="Registrar ata" description="Resuma a reunião e transforme as decisões em tarefas para a equipe." @close="notesModalOpen = false">
            <form id="event-notes-form" class="grid gap-5" @submit.prevent="submitNotes">
                <TextareaInput id="event-notes" v-model="notesForm.notes" label="Resumo da reunião" required :rows="4" :error="notesForm.errors.notes" />
                <div>
                    <p class="mb-2 text-[13px] font-medium text-slate-700">Tarefas geradas <span class="font-normal text-slate-400">(opcional)</span></p>
                    <RepeatableList v-model="notesForm.tasks" :create-item="blankNoteTask" :errors="notesForm.errors" error-path="tasks" item-label="Tarefa" add-label="Gerar tarefa" empty-title="Nenhuma tarefa gerada" empty-description="Adicione se a reunião definiu ações para alguém.">
                        <template #row="{ item, index, errors }">
                            <div class="grid grid-cols-1 gap-3">
                                <TextInput :id="`notes-task-title-${index}`" v-model="item.title" label="Tarefa" required :error="errors.title" />
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <Select :id="`notes-task-member-${index}`" v-model="item.assigned_to_member_id" label="Responsável" required :options="withEmpty(options.members, 'Selecione')" :error="errors.assigned_to_member_id" />
                                    <DatePicker :id="`notes-task-due-${index}`" v-model="item.due_at" label="Prazo" required :error="errors.due_at" />
                                </div>
                            </div>
                        </template>
                    </RepeatableList>
                </div>
            </form>
            <template #actions><Button type="submit" form="event-notes-form" :loading="notesForm.processing">Salvar ata</Button></template>
        </Modal>
    </AppLayout>
</template>
