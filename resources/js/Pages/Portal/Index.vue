<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import DataTable from '../../Components/Data/DataTable.vue';
import Modal from '../../Components/Overlays/Modal.vue';
import Button from '../../Components/UI/Button.vue';
import Card from '../../Components/UI/Card.vue';
import StatusPill from '../../Components/UI/StatusPill.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import CheckboxInput from '../../Components/Forms/CheckboxInput.vue';
import DatePicker from '../../Components/Forms/DatePicker.vue';
import Select from '../../Components/Forms/Select.vue';
import TextareaInput from '../../Components/Forms/TextareaInput.vue';
import { useConfirm } from '../../composables/useConfirm';

const { confirm } = useConfirm();
const props = defineProps({
    metrics: { type: Object, required: true },
    accesses: { type: Array, default: () => [] },
    messages: { type: Array, default: () => [] },
    tickets: { type: Array, default: () => [] },
    profileUpdates: { type: Array, default: () => [] },
    options: { type: Object, required: true },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const accessModalOpen = ref(false);
const messageModalOpen = ref(false);
const ticketModalOpen = ref(false);
const copiedPortalUrl = ref(false);
const portalUrl = computed(() => page.props.flash?.portal_url ?? null);
const withEmpty = (items, label = 'Selecione') => [{ value: '', label }, ...items];
const selectedTemplate = computed(() => props.options.templates.find((template) => template.value === Number(messageForm.message_template_id)));

const accessColumns = [{ key: 'client', label: 'Cliente' }, { key: 'contact', label: 'Contato' }, { key: 'status', label: 'Status' }, { key: 'actions', label: '' }];
const messageColumns = [{ key: 'subject', label: 'Mensagem' }, { key: 'channel', label: 'Canal' }, { key: 'status', label: 'Status' }];
const ticketColumns = [{ key: 'title', label: 'Chamado' }, { key: 'status', label: 'Status' }, { key: 'priority', label: 'Prioridade' }];
const profileColumns = [{ key: 'client', label: 'Cliente' }, { key: 'changes', label: 'Alterações' }, { key: 'created_at', label: 'Solicitado em' }, { key: 'actions', label: '' }];

const rejectModalOpen = ref(false);
const selectedProfileUpdate = ref(null);
const rejectForm = useForm({ review_notes: '' });

const accessForm = useForm({ client_id: '', name: '', email: '', expires_at: '' });
const messageForm = useForm({ client_id: '', message_template_id: '', channel: 'email', subject: '', body: '', create_ticket: false });
const ticketForm = useForm({ client_id: '', assigned_to_member_id: '', title: '', description: '', priority: 'normal', visible_to_client: true, due_at: '' });

function submitAccess() {
    accessForm.post('/plataforma/portal/accesses', { preserveScroll: true, onSuccess: () => accessModalOpen.value = false });
}

function submitMessage() {
    messageForm.post('/plataforma/portal/messages', { preserveScroll: true, onSuccess: () => messageModalOpen.value = false });
}

function submitTicket() {
    ticketForm.post('/plataforma/portal/tickets', { preserveScroll: true, onSuccess: () => ticketModalOpen.value = false });
}

async function revokeAccess(access) {
    if (!(await confirm({ title: `Revogar o acesso de ${access.name ?? 'este contato'}?`, message: 'O link e a senha deixam de funcionar imediatamente.', confirmLabel: 'Revogar acesso', tone: 'danger' }))) {
        return;
    }

    useForm({}).patch(`/plataforma/portal/accesses/${access.id}/revoke`, { preserveScroll: true });
}

async function copyPortalUrl() {
    if (!portalUrl.value) {
        return;
    }

    await navigator.clipboard.writeText(portalUrl.value);
    copiedPortalUrl.value = true;
    setTimeout(() => {
        copiedPortalUrl.value = false;
    }, 2000);
}

function approveProfileUpdate(update) {
    useForm({}).patch(`/plataforma/portal/profile-updates/${update.id}/approve`, { preserveScroll: true });
}

function openRejectProfileUpdate(update) {
    selectedProfileUpdate.value = update;
    rejectForm.reset();
    rejectModalOpen.value = true;
}

function submitRejectProfileUpdate() {
    rejectForm.patch(`/plataforma/portal/profile-updates/${selectedProfileUpdate.value.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectModalOpen.value = false;
        },
    });
}

function formatChanges(changes) {
    return Object.entries(changes ?? {}).map(([field, value]) => `${field}: ${value}`).join(' · ');
}
</script>

<template>
    <Head title="Portal do cliente" />
    <AppLayout title="Portal do cliente" active-nav="portal" :breadcrumbs="[{ label: 'Portal' }]">
        <div class="grid gap-4">

            <div v-if="portalUrl" class="rounded-lg border border-blue-200 bg-blue-50 p-4 ring-1 ring-inset ring-blue-200">
                <p class="text-sm font-semibold text-blue-900">Link de acesso ao portal</p>
                <p class="mt-1 text-sm text-blue-800">Envie este link para o cliente. Ele só será exibido nesta tela após a criação.</p>
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <TextInput id="portal-url" :model-value="portalUrl" label="URL de acesso" readonly />
                    </div>
                    <Button variant="secondary" class="shrink-0" @click="copyPortalUrl">
                        {{ copiedPortalUrl ? 'Copiado!' : 'Copiar link' }}
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-5">
                <Card title="Acessos ativos"><p class="text-2xl font-semibold text-slate-950">{{ metrics.active_accesses }}</p></Card>
                <Card title="Mensagens"><p class="text-2xl font-semibold text-slate-950">{{ metrics.messages }}</p></Card>
                <Card title="Chamados abertos"><p class="text-2xl font-semibold text-slate-950">{{ metrics.open_tickets }}</p></Card>
                <Card title="Consentimentos"><p class="text-2xl font-semibold text-slate-950">{{ metrics.consents }}</p></Card>
                <Card title="Perfil pendente"><p class="text-2xl font-semibold text-slate-950">{{ metrics.pending_profile_updates ?? 0 }}</p></Card>
            </div>

            <div v-if="can.manage" class="flex flex-wrap gap-2">
                <Link href="/plataforma/messages/batch"><Button variant="secondary" size="sm">Envio em lote</Button></Link>
                <Link href="/plataforma/message-templates"><Button variant="secondary" size="sm">Modelos de mensagem</Button></Link>
                <Link href="/plataforma/announcements"><Button variant="secondary" size="sm">Comunicados</Button></Link>
            </div>

            <div v-if="can.manage" class="flex flex-wrap justify-end gap-2">
                <Button variant="secondary" @click="accessModalOpen = true">Novo acesso</Button>
                <Button variant="secondary" @click="ticketModalOpen = true">Novo chamado</Button>
                <Button @click="messageModalOpen = true">Enviar mensagem</Button>
            </div>

            <DataTable v-if="profileUpdates.length" :columns="profileColumns" :rows="profileUpdates" empty-title="Nenhuma revisão pendente">
                <template #toolbar><div class="border-b border-slate-200 px-4 py-3"><h2 class="text-sm font-semibold text-slate-950">Alterações cadastrais pendentes</h2></div></template>
                <template #cell-client="{ row }">
                    <div>
                        <p class="font-semibold text-slate-950">{{ row.client.name }}</p>
                        <p class="text-xs text-slate-500">{{ row.contact.name }} · {{ row.contact.email }}</p>
                    </div>
                </template>
                <template #cell-changes="{ row }"><p class="text-sm text-slate-600">{{ formatChanges(row.changes) }}</p></template>
                <template #cell-actions="{ row }">
                    <div v-if="can.manage" class="flex justify-end gap-2">
                        <Button size="sm" @click="approveProfileUpdate(row)">Aprovar</Button>
                        <Button size="sm" variant="danger" @click="openRejectProfileUpdate(row)">Rejeitar</Button>
                    </div>
                </template>
            </DataTable>

            <DataTable :columns="accessColumns" :rows="accesses" empty-title="Nenhum acesso criado">
                <template #toolbar><div class="border-b border-slate-200 px-4 py-3"><h2 class="text-sm font-semibold text-slate-950">Acessos do portal</h2></div></template>
                <template #cell-client="{ row }"><span class="font-semibold text-slate-950">{{ row.client.name }}</span></template>
                <template #cell-contact="{ row }"><div><p>{{ row.name }}</p><p class="text-xs text-slate-500">{{ row.email }}</p></div></template>
                <template #cell-status="{ row }"><StatusPill :status="row.status" /></template>
                <template #cell-actions="{ row }"><div class="flex justify-end"><Button v-if="row.status === 'active'" size="sm" variant="danger" @click="revokeAccess(row)">Revogar</Button></div></template>
            </DataTable>

            <div class="grid gap-4 xl:grid-cols-2">
                <DataTable :columns="messageColumns" :rows="messages" empty-title="Nenhuma mensagem registrada">
                    <template #toolbar><div class="border-b border-slate-200 px-4 py-3"><h2 class="text-sm font-semibold text-slate-950">Comunicação recente</h2></div></template>
                    <template #cell-subject="{ row }"><div class="min-w-64"><Link :href="row.href" class="font-semibold text-slate-950 hover:text-blue-700">{{ row.subject || row.client.name }}</Link><p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ row.body }}</p></div></template>
                    <template #cell-status="{ row }"><StatusPill :status="row.status" /></template>
                </DataTable>
                <DataTable :columns="ticketColumns" :rows="tickets" empty-title="Nenhum chamado encontrado">
                    <template #toolbar><div class="border-b border-slate-200 px-4 py-3"><h2 class="text-sm font-semibold text-slate-950">Chamados</h2></div></template>
                    <template #cell-title="{ row }"><div class="min-w-64"><Link :href="row.href" class="font-semibold text-slate-950 hover:text-blue-700">{{ row.title }}</Link><p class="mt-1 text-xs text-slate-500">{{ row.client.name }} · {{ row.assigned_to || 'Sem responsável' }}</p></div></template>
                    <template #cell-status="{ row }"><StatusPill :status="row.status" /></template>
                </DataTable>
            </div>
        </div>

        <Modal persistent v-if="accessModalOpen" open title="Acesso ao portal" @close="accessModalOpen = false">
            <form id="access-form" class="grid gap-4" @submit.prevent="submitAccess">
                <Select id="access-client" v-model="accessForm.client_id" label="Cliente" :options="withEmpty(options.clients)" :error="accessForm.errors.client_id" />
                <TextInput id="access-name" v-model="accessForm.name" label="Nome do contato" required :error="accessForm.errors.name" />
                <TextInput id="access-email" v-model="accessForm.email" type="email" label="E-mail" required :error="accessForm.errors.email" />
                <DatePicker id="access-expires" v-model="accessForm.expires_at" label="Expira em" :error="accessForm.errors.expires_at" />
            </form>
            <template #actions><Button type="submit" form="access-form" :loading="accessForm.processing">Salvar</Button></template>
        </Modal>

        <Modal persistent v-if="messageModalOpen" open title="Mensagem ao cliente" @close="messageModalOpen = false">
            <form id="message-form" class="grid gap-4" @submit.prevent="submitMessage">
                <Select id="message-client" v-model="messageForm.client_id" label="Cliente" :options="withEmpty(options.clients)" :error="messageForm.errors.client_id" />
                <Select id="message-template" v-model="messageForm.message_template_id" label="Modelo" :options="withEmpty(options.templates, 'Sem modelo')" :error="messageForm.errors.message_template_id" />
                <Select id="message-channel" v-model="messageForm.channel" label="Canal" :options="[{ value: 'email', label: 'E-mail' }, { value: 'whatsapp', label: 'WhatsApp' }, { value: 'phone', label: 'Telefone' }, { value: 'portal', label: 'Portal' }]" :error="messageForm.errors.channel" />
                <TextInput id="message-subject" v-model="messageForm.subject" label="Assunto" :error="messageForm.errors.subject" />
                <TextareaInput id="message-body" v-model="messageForm.body" :placeholder="selectedTemplate?.body" label="Mensagem" :error="messageForm.errors.body" />
                <CheckboxInput v-model="messageForm.create_ticket" label="Criar chamado a partir da mensagem" />
            </form>
            <template #actions><Button type="submit" form="message-form" :loading="messageForm.processing">Salvar</Button></template>
        </Modal>

        <Modal persistent v-if="ticketModalOpen" open title="Chamado" @close="ticketModalOpen = false">
            <form id="ticket-form" class="grid gap-4" @submit.prevent="submitTicket">
                <Select id="ticket-client" v-model="ticketForm.client_id" label="Cliente" :options="withEmpty(options.clients)" :error="ticketForm.errors.client_id" />
                <TextInput id="ticket-title" v-model="ticketForm.title" label="Título" required :error="ticketForm.errors.title" />
                <TextareaInput id="ticket-description" v-model="ticketForm.description" label="Descrição" :error="ticketForm.errors.description" />
                <div class="grid gap-4 sm:grid-cols-3"><Select id="ticket-assignee" v-model="ticketForm.assigned_to_member_id" label="Responsável" :options="withEmpty(options.members, 'Sem responsável')" :error="ticketForm.errors.assigned_to_member_id" /><Select id="ticket-priority" v-model="ticketForm.priority" label="Prioridade" :options="[{ value: 'low', label: 'Baixa' }, { value: 'normal', label: 'Normal' }, { value: 'high', label: 'Alta' }]" /><DatePicker id="ticket-due" v-model="ticketForm.due_at" label="Prazo" /></div>
            </form>
            <template #actions><Button type="submit" form="ticket-form" :loading="ticketForm.processing">Salvar</Button></template>
        </Modal>

        <Modal persistent v-if="rejectModalOpen" open title="Rejeitar alteração cadastral" @close="rejectModalOpen = false">
            <form id="reject-profile-form" class="grid gap-4" @submit.prevent="submitRejectProfileUpdate">
                <TextareaInput id="reject-notes" v-model="rejectForm.review_notes" label="Motivo (opcional)" :error="rejectForm.errors.review_notes" />
            </form>
            <template #footer>
                <Button variant="secondary" @click="rejectModalOpen = false">Cancelar</Button>
                <Button type="submit" form="reject-profile-form" variant="danger" :loading="rejectForm.processing">Rejeitar</Button>
            </template>
        </Modal>
    </AppLayout>
</template>
