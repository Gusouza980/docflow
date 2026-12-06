<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Card from '../../Components/UI/Card.vue';
import Button from '../../Components/UI/Button.vue';
import Badge from '../../Components/UI/Badge.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import DatePicker from '../../Components/Forms/DatePicker.vue';
import CheckboxInput from '../../Components/Forms/CheckboxInput.vue';
import DisplayDate from '../../Components/UI/DisplayDate.vue';
import { useConfirm } from '../../composables/useConfirm';
import ContractEditModal from '../../Components/Contracts/ContractEditModal.vue';
import { ref } from 'vue';

const { confirm } = useConfirm();
const props = defineProps({
    contract: { type: Object, required: true },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const editOpen = ref(false);

const renewForm = useForm({
    ends_at: '',
    create_receivable_recurrence: false,
});

const cancelForm = useForm({
    cancel_reason: '',
});

const money = (cents) => {
    if (cents === null || cents === undefined) {
        return '—';
    }

    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(cents) / 100);
};

function renew() {
    renewForm.post(`/plataforma/contracts/${props.contract.id}/renew`, { preserveScroll: true });
}

function activate() {
    useForm({}).post(`/plataforma/contracts/${props.contract.id}/activate`, { preserveScroll: true });
}

async function cancel() {
    if (!(await confirm({ title: 'Cancelar este contrato?', message: 'A cobrança recorrente vinculada é pausada.', confirmLabel: 'Cancelar contrato', cancelLabel: 'Manter', tone: 'danger' }))) {
        return;
    }

    cancelForm.post(`/plataforma/contracts/${props.contract.id}/cancel`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Contrato ${contract.code}`" />
    <AppLayout
        :title="`Contrato ${contract.code}`"
        active-nav="contracts"
        :breadcrumbs="[{ label: 'Contratos', href: '/plataforma/contracts' }, { label: contract.code }]"
    >
        <div class="grid gap-4">

            <Card :title="contract.code">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-600">
                            Cliente:
                            <Link v-if="contract.client_href" :href="contract.client_href" class="font-semibold underline">{{ contract.client_name }}</Link>
                            <span v-else>{{ contract.client_name }}</span>
                        </p>
                        <p class="mt-2 text-sm text-slate-700">{{ money(contract.amount_cents) }} · {{ contract.billing_interval_label }}</p>
                        <p class="mt-1 text-sm text-slate-500"><DisplayDate :value="contract.starts_at" mode="datetime" fallback="—" /> → <DisplayDate :value="contract.ends_at" fallback="sem término" /></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge :tone="contract.is_expiring_soon ? 'warning' : 'secondary'">{{ contract.status_label }}</Badge>
                        <Button v-if="can.manage && ['draft', 'active'].includes(contract.status)" size="sm" variant="secondary" icon="edit" @click="editOpen = true">Editar</Button>
                    </div>
                </div>
            </Card>

            <div class="grid gap-4 lg:grid-cols-2">
                <Card title="Limites do contrato">
                    <p class="text-xs font-semibold uppercase text-slate-500">O que está incluso</p>
                    <p class="mt-1 whitespace-pre-wrap text-sm text-slate-700">{{ contract.scope_included || '—' }}</p>
                    <p class="mt-4 text-xs font-semibold uppercase text-slate-500">O que não está incluso</p>
                    <p class="mt-1 whitespace-pre-wrap text-sm text-slate-700">{{ contract.scope_excluded || '—' }}</p>
                </Card>

                <Card title="Serviços vinculados">
                    <ul v-if="contract.services?.length" class="grid gap-2">
                        <li v-for="service in contract.services" :key="service.id" class="text-sm text-slate-700">
                            {{ service.name }} · {{ service.status_label }}
                        </li>
                    </ul>
                    <p v-else class="text-sm text-slate-500">Nenhum serviço vinculado.</p>
                </Card>
            </div>

            <Card title="Cobrança recorrente">
                <div v-if="contract.receivable_recurrence" class="grid gap-1 text-sm text-slate-700">
                    <p>
                        {{ money(contract.receivable_recurrence.amount_cents) }}
                        · {{ contract.receivable_recurrence.frequency === 'yearly' ? 'Anual' : 'Mensal' }}
                        · {{ contract.receivable_recurrence.is_active ? 'Ativa' : 'Pausada' }}
                    </p>
                    <p v-if="contract.receivable_recurrence.end_date" class="text-xs text-slate-500">
                        Até <DisplayDate :value="contract.receivable_recurrence.end_date" />
                    </p>
                    <Link :href="contract.receivable_recurrence.href" class="mt-2 text-sm font-semibold underline">Abrir financeiro</Link>
                </div>
                <p v-else class="text-sm text-slate-500">Nenhuma mensalidade vinculada a este contrato.</p>
            </Card>

            <Card v-if="can.manage && contract.status !== 'canceled'" title="Ações">
                <div class="grid gap-4 lg:grid-cols-2">
                    <form v-if="contract.status === 'draft'" class="grid gap-3" @submit.prevent="activate">
                        <p class="text-sm font-semibold text-slate-900">Ativar</p>
                        <p class="text-sm text-slate-500">Contratos mensais ou anuais com a opção de cobrança passam a gerar a recorrência ao serem ativados.</p>
                        <Button type="submit" size="sm">Ativar contrato</Button>
                    </form>
                    <form class="grid gap-3" @submit.prevent="renew">
                        <p class="text-sm font-semibold text-slate-900">Renovar</p>
                        <DatePicker id="renew-ends-at" v-model="renewForm.ends_at" label="Nova data de término (opcional)" :error="renewForm.errors.ends_at" />
                        <CheckboxInput
                            v-if="!contract.receivable_recurrence && ['month', 'year'].includes(contract.billing_interval)"
                            v-model="renewForm.create_receivable_recurrence"
                            label="Gerar mensalidade no financeiro"
                        />
                        <Button type="submit" size="sm" :disabled="renewForm.processing">Renovar contrato</Button>
                    </form>
                    <form class="grid gap-3" @submit.prevent="cancel">
                        <p class="text-sm font-semibold text-slate-900">Cancelar</p>
                        <TextInput id="cancel-reason" v-model="cancelForm.cancel_reason" label="Motivo" :error="cancelForm.errors.cancel_reason" />
                        <Button type="submit" size="sm" variant="danger" :disabled="cancelForm.processing">Cancelar contrato</Button>
                    </form>
                </div>
            </Card>
        </div>
        <ContractEditModal v-if="editOpen" :contract="contract" @close="editOpen = false" />
    </AppLayout>
</template>
