<script setup>
/*
 * columns: { key, label, align?: 'left'|'right'|'center', sortable?, class? }
 * slots: toolbar · cell-<key> ({ row, value }) · empty · footer
 * Sorting is controlled: pass `sort` ({ key, direction }) and handle @sort.
 */
import EmptyState from '../Feedback/EmptyState.vue';
import Icon from '../Icons/Icon.vue';
import Skeleton from '../UI/Skeleton.vue';

defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    emptyTitle: { type: String, default: 'Nenhum registro encontrado' },
    emptyDescription: { type: String, default: 'Ajuste os filtros ou crie um novo registro para continuar.' },
    emptyIcon: { type: String, default: 'inbox' },
    sort: { type: Object, default: null },
    clickable: { type: Boolean, default: false },
    dense: { type: Boolean, default: false },
});

defineEmits(['sort', 'row-click']);

const align = { right: 'text-right', center: 'text-center', left: 'text-left' };
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <slot name="toolbar" />
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/80">
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            :aria-sort="sort?.key === column.key ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined"
                            :class="['whitespace-nowrap px-4 py-2.5 text-xs font-medium text-slate-500', align[column.align] ?? 'text-left', column.class]"
                        >
                            <button v-if="column.sortable" type="button" class="focus-ring -mx-1 inline-flex items-center gap-1 rounded px-1 hover:text-slate-900" @click="$emit('sort', column.key)">
                                {{ column.label }}
                                <Icon :name="sort?.key === column.key ? (sort.direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'chevrons-up-down'" :size="12" :class="sort?.key === column.key ? 'text-blue-600' : 'text-slate-300'" />
                            </button>
                            <template v-else>{{ column.label }}</template>
                        </th>
                    </tr>
                </thead>
                <tbody v-if="loading" class="divide-y divide-slate-100">
                    <tr v-for="index in 4" :key="index">
                        <td v-for="column in columns" :key="column.key" class="px-4 py-3.5"><Skeleton class-name="h-4 w-full max-w-48" /></td>
                    </tr>
                </tbody>
                <tbody v-else-if="rows.length" class="divide-y divide-slate-100">
                    <tr
                        v-for="row in rows"
                        :key="row.id ?? row[columns[0].key]"
                        :class="['transition-colors hover:bg-slate-50/80', clickable ? 'cursor-pointer' : '']"
                        @click="clickable && $emit('row-click', row)"
                    >
                        <td v-for="column in columns" :key="column.key" :class="['px-4 align-middle text-slate-600', dense ? 'py-2' : 'py-3.5', align[column.align] ?? 'text-left', column.class]">
                            <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                                {{ row[column.key] }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="!loading && !rows.length">
            <slot name="empty">
                <EmptyState :title="emptyTitle" :description="emptyDescription" :icon="emptyIcon" />
            </slot>
        </div>
        <slot name="footer" />
    </div>
</template>
