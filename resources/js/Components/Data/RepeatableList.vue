<script setup>
/*
 * RepeatableList — the editor for "add N items" inside forms
 * (template items, request items, checklist, recurring charges…).
 *
 *   <RepeatableList v-model="form.items" :create-item="() => ({ title: '' })"
 *                   :errors="form.errors" error-path="items" :min="1" item-label="Tarefa">
 *       <template #row="{ item, index, errors }">
 *           <TextInput v-model="item.title" :error="errors.title" … />
 *       </template>
 *   </RepeatableList>
 *
 * Reorder with the grip (drag, or ↑/↓ while it is focused), duplicate and
 * remove from the row actions. Rows are keyed internally, so inputs keep
 * their focus and state while the list changes.
 */
import { computed, nextTick, ref } from 'vue';
import Button from '../UI/Button.vue';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    modelValue: { type: Array, required: true },
    createItem: { type: Function, required: true },
    min: { type: Number, default: 0 },
    max: { type: Number, default: null },
    itemLabel: { type: String, default: 'Item' },
    addLabel: { type: String, default: null },
    emptyTitle: { type: String, default: 'Nenhum item adicionado' },
    emptyDescription: { type: String, default: null },
    reorderable: { type: Boolean, default: true },
    duplicable: { type: Boolean, default: true },
    /** Inertia form errors (flat map) and the prefix of this list, e.g. "items". */
    errors: { type: Object, default: () => ({}) },
    errorPath: { type: String, default: 'items' },
});

const emit = defineEmits(['update:modelValue', 'add', 'remove']);

const root = ref(null);
const dragIndex = ref(null);
const overIndex = ref(null);
const dragEnabled = ref(null);

const keys = new WeakMap();
let sequence = 0;
const keyOf = (item) => {
    if (!keys.has(item)) {
        keys.set(item, ++sequence);
    }

    return keys.get(item);
};

const canAdd = computed(() => props.max === null || props.modelValue.length < props.max);
const canRemove = computed(() => props.modelValue.length > props.min);
const listError = computed(() => props.errors[props.errorPath] ?? null);

function rowErrors(index) {
    const prefix = `${props.errorPath}.${index}.`;

    return Object.fromEntries(Object.entries(props.errors).filter(([key]) => key.startsWith(prefix)).map(([key, message]) => [key.slice(prefix.length), message]));
}

const errorCount = (index) => Object.keys(rowErrors(index)).length;

function commit(list) {
    emit('update:modelValue', list);
}

function focusRow(index) {
    nextTick(() => {
        const row = root.value?.querySelectorAll('[data-row]')[index];

        row?.querySelector('input:not([type="hidden"]):not([disabled]), textarea, select, [role="combobox"]')?.focus();
    });
}

function add() {
    if (!canAdd.value) {
        return;
    }

    commit([...props.modelValue, props.createItem(props.modelValue.length)]);
    emit('add');
    focusRow(props.modelValue.length);
}

function remove(index) {
    if (!canRemove.value) {
        return;
    }

    const next = props.modelValue.filter((_, i) => i !== index);

    commit(next);
    emit('remove', index);
    focusRow(Math.min(index, next.length - 1));
}

function duplicate(index) {
    if (!canAdd.value) {
        return;
    }

    const copy = JSON.parse(JSON.stringify(props.modelValue[index]));
    const next = [...props.modelValue];

    next.splice(index + 1, 0, copy);
    commit(next);
    focusRow(index + 1);
}

function move(from, to) {
    if (to < 0 || to >= props.modelValue.length || from === to) {
        return;
    }

    const next = [...props.modelValue];
    const [item] = next.splice(from, 1);

    next.splice(to, 0, item);
    commit(next);
    nextTick(() => root.value?.querySelectorAll('[data-grip]')[to]?.focus());
}

function onGripKeydown(event, index) {
    if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
        event.preventDefault();
        move(index, index + (event.key === 'ArrowUp' ? -1 : 1));
    }
}

function onDragStart(event, index) {
    if (dragEnabled.value !== index) {
        event.preventDefault();

        return;
    }

    dragIndex.value = index;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(index));
}

function onDragEnd() {
    dragIndex.value = null;
    overIndex.value = null;
    dragEnabled.value = null;
}

function onDrop(index) {
    if (dragIndex.value !== null) {
        move(dragIndex.value, index);
    }

    onDragEnd();
}
</script>

<template>
    <div ref="root" class="grid gap-3">
        <div v-if="modelValue.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
            <p class="text-sm font-medium text-slate-700">{{ emptyTitle }}</p>
            <p v-if="emptyDescription" class="mx-auto mt-1 max-w-sm text-xs text-slate-500">{{ emptyDescription }}</p>
        </div>

        <TransitionGroup v-else tag="ol" name="rl" class="grid gap-3">
            <li
                v-for="(item, index) in modelValue"
                :key="keyOf(item)"
                data-row
                :draggable="reorderable && dragEnabled === index"
                :class="[
                    'group/row relative flex gap-3 rounded-xl border bg-white p-3 pl-2 shadow-xs transition',
                    errorCount(index) ? 'border-red-300' : 'border-slate-200 focus-within:border-slate-300',
                    dragIndex === index ? 'opacity-40' : '',
                    overIndex === index && dragIndex !== null && dragIndex !== index ? 'ring-2 ring-blue-500 ring-offset-1' : '',
                ]"
                @dragstart="onDragStart($event, index)"
                @dragend="onDragEnd"
                @dragover.prevent="overIndex = index"
                @drop.prevent="onDrop(index)"
            >
                <div class="flex w-8 shrink-0 flex-col items-center gap-1.5 pt-0.5">
                    <button
                        v-if="reorderable && modelValue.length > 1"
                        type="button"
                        data-grip
                        class="focus-ring flex h-7 w-7 cursor-grab items-center justify-center rounded-md text-slate-300 transition hover:bg-slate-100 hover:text-slate-600 active:cursor-grabbing"
                        :aria-label="`Reordenar ${itemLabel.toLowerCase()} ${index + 1}. Use as setas para mover.`"
                        @mousedown="dragEnabled = index"
                        @mouseup="dragEnabled = null"
                        @keydown="onGripKeydown($event, index)"
                    >
                        <Icon name="grip" :size="16" />
                    </button>
                    <span :class="['flex h-6 min-w-6 items-center justify-center rounded-full px-1 text-xs font-semibold tabular-nums', errorCount(index) ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-600']" :title="`${itemLabel} ${index + 1}`">{{ index + 1 }}</span>
                </div>

                <div class="min-w-0 flex-1 *:min-w-0">
                    <slot name="row" :item="item" :index="index" :errors="rowErrors(index)" />
                </div>

                <div class="flex shrink-0 flex-col gap-0.5 opacity-100 transition sm:opacity-0 sm:group-hover/row:opacity-100 sm:group-focus-within/row:opacity-100">
                    <button v-if="duplicable" type="button" :disabled="!canAdd" class="focus-ring flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:pointer-events-none disabled:opacity-40" :aria-label="`Duplicar ${itemLabel.toLowerCase()} ${index + 1}`" title="Duplicar" @click="duplicate(index)">
                        <Icon name="copy" :size="15" />
                    </button>
                    <button type="button" :disabled="!canRemove" class="focus-ring flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-600 disabled:pointer-events-none disabled:opacity-40" :aria-label="`Remover ${itemLabel.toLowerCase()} ${index + 1}`" :title="canRemove ? 'Remover' : `Mínimo de ${min}`" @click="remove(index)">
                        <Icon name="trash" :size="15" />
                    </button>
                </div>
            </li>
        </TransitionGroup>

        <p v-if="listError" class="text-xs font-medium text-red-600" role="alert">{{ listError }}</p>

        <div class="flex items-center justify-between gap-3">
            <Button variant="soft" size="sm" icon="plus" :disabled="!canAdd" @click="add">{{ addLabel ?? `Adicionar ${itemLabel.toLowerCase()}` }}</Button>
            <p class="text-xs tabular-nums text-slate-500">
                {{ modelValue.length }} {{ modelValue.length === 1 ? 'item' : 'itens' }}<template v-if="max"> · máx. {{ max }}</template>
            </p>
        </div>
    </div>
</template>

<style scoped>
.rl-move,
.rl-enter-active,
.rl-leave-active {
    transition: all 0.18s ease;
}

.rl-enter-from,
.rl-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}

.rl-leave-active {
    position: absolute;
    width: 100%;
}
</style>
