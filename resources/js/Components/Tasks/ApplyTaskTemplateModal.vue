<script setup>
/* Turns a template into real tasks, with a live preview of every due date. */
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '../Overlays/Modal.vue';
import Button from '../UI/Button.vue';
import Select from '../Forms/Select.vue';
import DatePicker from '../Forms/DatePicker.vue';
import { addDays, formatBR, parseISO, toISO } from '../../lib/date';

const props = defineProps({
    template: { type: Object, required: true },
    clients: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = useForm({
    client_id: '',
    assigned_to_member_id: '',
    base_date: toISO(new Date()),
});

const preview = computed(() => {
    const base = parseISO(form.base_date);

    return props.template.items.map((item) => ({
        title: item.title,
        due: base ? formatBR(toISO(addDays(base, Number(item.due_in_days) || 0))) : '—',
        offset: Number(item.due_in_days) || 0,
    }));
});

function submit() {
    form.post(`/plataforma/task-templates/${props.template.id}/create-tasks`, { preserveScroll: true, onSuccess: () => emit('close') });
}
</script>

<template>
    <Modal persistent open size="md" icon="tasks" :title="`Criar tarefas: ${template.name}`" description="As tarefas nascem com os prazos já calculados a partir da data base." @close="emit('close')">
        <form id="apply-template-form" class="grid gap-4" @submit.prevent="submit">
            <Select id="apply-template-client" v-model="form.client_id" label="Cliente" optional clearable placeholder="Sem cliente" search-placeholder="Buscar cliente…" :options="clients" :error="form.errors.client_id" />
            <Select id="apply-template-member" v-model="form.assigned_to_member_id" label="Responsável" required placeholder="Selecione quem vai executar" :options="members" :error="form.errors.assigned_to_member_id" />
            <DatePicker id="apply-template-date" v-model="form.base_date" label="Data base" :clearable="false" :error="form.errors.base_date" hint="Os prazos contam a partir desta data." />
        </form>

        <div class="mt-5 overflow-hidden rounded-xl border border-slate-200">
            <p class="border-b border-slate-100 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-500">Prévia · {{ preview.length }} tarefas</p>
            <ol class="divide-y divide-slate-100">
                <li v-for="(row, index) in preview" :key="index" class="flex items-center gap-3 px-3 py-2 text-sm">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold tabular-nums text-slate-600">{{ index + 1 }}</span>
                    <span class="min-w-0 flex-1 truncate text-slate-800">{{ row.title }}</span>
                    <span class="shrink-0 text-xs tabular-nums text-slate-500">D+{{ row.offset }}</span>
                    <span class="w-20 shrink-0 text-right text-sm font-medium tabular-nums text-slate-900">{{ row.due }}</span>
                </li>
            </ol>
        </div>

        <template #actions>
            <Button type="submit" form="apply-template-form" :loading="form.processing" icon="check">Criar {{ preview.length }} tarefas</Button>
        </template>
    </Modal>
</template>
