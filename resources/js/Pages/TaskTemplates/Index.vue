<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import Alert from '../../Components/Feedback/Alert.vue';
import DataTable from '../../Components/Data/DataTable.vue';
import Button from '../../Components/UI/Button.vue';
import Badge from '../../Components/UI/Badge.vue';
import IconButton from '../../Components/UI/IconButton.vue';
import PageHeader from '../../Components/Layout/PageHeader.vue';
import TaskTemplateFormModal from '../../Components/Tasks/TaskTemplateFormModal.vue';
import ApplyTaskTemplateModal from '../../Components/Tasks/ApplyTaskTemplateModal.vue';

const props = defineProps({
    templates: { type: Array, default: () => [] },
    options: { type: Object, required: true },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
// null = closed · 'new' = create · template object = edit
const formTarget = ref(null);
const applyTarget = ref(null);

const columns = [
    { key: 'name', label: 'Modelo' },
    { key: 'items', label: 'Tarefas' },
    { key: 'priority', label: 'Prioridade padrão' },
    { key: 'actions', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Modelos de tarefas" />
    <AppLayout title="Modelos de tarefas" active-nav="task-templates" :breadcrumbs="[{ label: 'Modelos' }]">
        <PageHeader description="Rotinas reutilizáveis com prazos relativos: crie o modelo uma vez e gere as tarefas em segundos.">
            <Button v-if="can.create" icon="plus" @click="formTarget = 'new'">Novo modelo</Button>
        </PageHeader>

        <div class="grid gap-4">
            <Alert v-if="page.props.flash?.status" tone="success">{{ page.props.flash.status }}</Alert>
            <Alert v-if="page.props.flash?.error" tone="danger">{{ page.props.flash.error }}</Alert>

            <DataTable :columns="columns" :rows="templates" empty-title="Nenhum modelo ainda" empty-description="Crie um modelo com as tarefas que se repetem a cada novo cliente." empty-icon="copy">
                <template #cell-name="{ row }">
                    <div class="min-w-56">
                        <p class="font-semibold text-slate-900">{{ row.name }}</p>
                        <p class="mt-0.5 max-w-md truncate text-xs text-slate-500">{{ row.description || 'Sem descrição' }}</p>
                    </div>
                </template>
                <template #cell-items="{ row }">
                    <div class="max-w-sm">
                        <p class="text-sm font-medium tabular-nums text-slate-800">{{ row.items.length }} {{ row.items.length === 1 ? 'tarefa' : 'tarefas' }}</p>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ row.items.slice(0, 2).map((item) => item.title).join(' · ') }}<template v-if="row.items.length > 2"> · +{{ row.items.length - 2 }}</template></p>
                    </div>
                </template>
                <template #cell-priority="{ row }">
                    <div class="flex items-center gap-2">
                        <Badge :tone="row.priority === 'critical' ? 'danger' : row.priority === 'high' ? 'warning' : 'neutral'" dot>{{ row.priority_label }}</Badge>
                        <Badge v-if="row.is_active === false" tone="neutral" size="sm">Inativo</Badge>
                    </div>
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-1.5">
                        <IconButton v-if="can.update" label="Editar modelo" icon="edit" variant="ghost" size="sm" @click="formTarget = row" />
                        <Button size="sm" variant="soft" icon="tasks" @click="applyTarget = row">Criar tarefas</Button>
                    </div>
                </template>
            </DataTable>
        </div>

        <TaskTemplateFormModal v-if="formTarget" :key="formTarget === 'new' ? 'new' : formTarget.id" :template="formTarget === 'new' ? null : formTarget" :priorities="options.priorities ?? []" @close="formTarget = null" />
        <ApplyTaskTemplateModal v-if="applyTarget" :template="applyTarget" :clients="options.clients ?? []" :members="options.members ?? []" @close="applyTarget = null" />
    </AppLayout>
</template>
