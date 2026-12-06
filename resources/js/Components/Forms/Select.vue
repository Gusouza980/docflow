<script setup>
/*
 * Select — the single dropdown for the whole product.
 *   • single or `multiple` (chips)
 *   • `searchable` (accent-insensitive), `remote` + @search for server filtering
 *   • `clearable`, `creatable` (@create), option groups, descriptions, max items
 *   • keyboard: ↑ ↓ Home End Enter Esc, type to search, Backspace removes last chip
 * Options: { value, label, description?, group?, disabled?, keywords? }
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import FieldWrapper from './FieldWrapper.vue';
import Icon from '../Icons/Icon.vue';
import Chip from '../UI/Chip.vue';
import { useFloating } from '../../composables/useFloating';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: [String, Number, Array], default: '' },
    options: { type: Array, default: () => [] },
    multiple: { type: Boolean, default: false },
    searchable: { type: Boolean, default: null },
    clearable: { type: Boolean, default: false },
    creatable: { type: Boolean, default: false },
    remote: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    maxItems: { type: Number, default: null },
    selectAll: { type: Boolean, default: false },
    placeholder: { type: String, default: 'Selecione' },
    searchPlaceholder: { type: String, default: 'Buscar…' },
    emptyText: { type: String, default: 'Nenhum resultado' },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
});

const emit = defineEmits(['update:modelValue', 'search', 'create', 'open', 'close']);

const open = ref(false);
const query = ref('');
const activeIndex = ref(0);
const trigger = ref(null);
const panel = ref(null);
const searchInput = ref(null);
const listElement = ref(null);

const { style: floatingStyle, placement } = useFloating(trigger, panel, open, { matchWidth: true, maxHeight: 360 });

// Legacy lists carry a leading { value: '' } row ("Selecione", "Todos"). Treat it
// as the placeholder + a way to clear, instead of an ordinary option.
const emptyOption = computed(() => props.options.find((option) => option.value === '' || option.value === null));
const listOptions = computed(() => props.options.filter((option) => option !== emptyOption.value));
const shownPlaceholder = computed(() => emptyOption.value?.label ?? props.placeholder);
const canClear = computed(() => props.clearable || (Boolean(emptyOption.value) && !props.required && !props.multiple));

const isSearchable = computed(() => props.searchable ?? (props.remote || props.creatable || listOptions.value.length > 7));

const normalize = (value) => String(value ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const same = (a, b) => String(a) === String(b);

const selectedValues = computed(() => {
    if (props.multiple) {
        return Array.isArray(props.modelValue) ? props.modelValue : [];
    }

    return props.modelValue === '' || props.modelValue === null || props.modelValue === undefined ? [] : [props.modelValue];
});

const selectedOptions = computed(() => selectedValues.value.map((value) => listOptions.value.find((option) => same(option.value, value)) ?? { value, label: String(value) }));
const hasSelection = computed(() => selectedValues.value.length > 0);
const isSelected = (option) => selectedValues.value.some((value) => same(value, option.value));
const limitReached = computed(() => props.multiple && props.maxItems !== null && selectedValues.value.length >= props.maxItems);

const visibleOptions = computed(() => {
    const term = normalize(query.value.trim());

    if (props.remote || term === '') {
        return listOptions.value;
    }

    return listOptions.value.filter((option) => normalize(`${option.label} ${option.description ?? ''} ${option.keywords ?? ''}`).includes(term));
});

const canCreate = computed(() => {
    const term = query.value.trim();

    return props.creatable && term !== '' && !listOptions.value.some((option) => normalize(option.label) === normalize(term));
});

/** Flat rows in render order: group headers are not navigable. */
const rows = computed(() => {
    const list = [];
    let currentGroup = null;

    visibleOptions.value.forEach((option) => {
        if (option.group && option.group !== currentGroup) {
            currentGroup = option.group;
            list.push({ kind: 'group', label: option.group, key: `g-${option.group}` });
        }

        list.push({ kind: 'option', option, key: `o-${option.value}` });
    });

    if (canCreate.value) {
        list.push({ kind: 'create', key: 'create' });
    }

    return list;
});

const navigable = computed(() => rows.value.map((row, index) => ({ row, index })).filter(({ row }) => row.kind !== 'group' && !(row.kind === 'option' && isDisabled(row.option))));

function isDisabled(option) {
    return Boolean(option.disabled) || (limitReached.value && !isSelected(option));
}

function commit(value) {
    emit('update:modelValue', value);
}

function toggle(option) {
    if (isDisabled(option)) {
        return;
    }

    if (props.multiple) {
        commit(isSelected(option) ? selectedValues.value.filter((value) => !same(value, option.value)) : [...selectedValues.value, option.value]);
        query.value = '';
        nextTick(() => searchInput.value?.focus());

        return;
    }

    commit(option.value);
    close(true);
}

function removeValue(value) {
    commit(selectedValues.value.filter((current) => !same(current, value)));
}

function clearAll(event) {
    event?.stopPropagation();
    commit(props.multiple ? [] : '');
}

function toggleAll() {
    const selectable = listOptions.value.filter((option) => !option.disabled);
    const all = selectable.every(isSelected);

    commit(all ? [] : selectable.map((option) => option.value));
}

function create() {
    emit('create', query.value.trim());
    query.value = '';

    if (!props.multiple) {
        close(true);
    }
}

function openPanel() {
    if (props.disabled || open.value) {
        return;
    }

    open.value = true;
    query.value = '';
    emit('open');

    const firstSelected = rows.value.findIndex((row) => row.kind === 'option' && isSelected(row.option));

    activeIndex.value = firstSelected !== -1 ? firstSelected : (navigable.value[0]?.index ?? 0);

}

// The panel is invisible until positioned; only then can it take focus.
watch(() => floatingStyle.value.visibility, (visibility) => {
    if (visibility === 'visible' && open.value) {
        (isSearchable.value ? searchInput.value : panel.value)?.focus({ preventScroll: true });
        scrollActiveIntoView();
    }
}, { flush: 'post' });

function close(returnFocus = false) {
    if (!open.value) {
        return;
    }

    open.value = false;
    query.value = '';
    emit('close');

    if (returnFocus) {
        nextTick(() => trigger.value?.focus());
    }
}

function move(step) {
    const list = navigable.value;

    if (list.length === 0) {
        return;
    }

    const position = list.findIndex(({ index }) => index === activeIndex.value);
    const next = position === -1 ? (step > 0 ? 0 : list.length - 1) : (position + step + list.length) % list.length;

    activeIndex.value = list[next].index;
    scrollActiveIntoView();
}

function scrollActiveIntoView() {
    nextTick(() => listElement.value?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
}

function chooseActive() {
    const row = rows.value[activeIndex.value];

    if (row?.kind === 'option') {
        toggle(row.option);
    } else if (row?.kind === 'create') {
        create();
    }
}

function onPanelKeydown(event) {
    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            move(1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            move(-1);
            break;
        case 'Home':
            event.preventDefault();
            activeIndex.value = navigable.value[0]?.index ?? 0;
            scrollActiveIntoView();
            break;
        case 'End':
            event.preventDefault();
            activeIndex.value = navigable.value.at(-1)?.index ?? 0;
            scrollActiveIntoView();
            break;
        case 'Enter':
            event.preventDefault();
            chooseActive();
            break;
        case 'Escape':
            // Prevent the surrounding Modal from closing as well.
            event.preventDefault();
            close(true);
            break;
        case 'Tab':
            close();
            break;
        case 'Backspace':
            if (props.multiple && query.value === '' && selectedValues.value.length) {
                removeValue(selectedValues.value.at(-1));
            }

            break;
        default:
    }
}

function onTriggerKeydown(event) {
    if (props.disabled) {
        return;
    }

    if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
        event.preventDefault();
        openPanel();
    } else if (event.key === 'Backspace' && props.multiple && selectedValues.value.length) {
        removeValue(selectedValues.value.at(-1));
    }
}

function onDocumentPointer(event) {
    if (open.value && !trigger.value?.contains(event.target) && !panel.value?.contains(event.target)) {
        close();
    }
}

watch(query, (value) => {
    if (props.remote) {
        emit('search', value);
    }

    activeIndex.value = navigable.value[0]?.index ?? 0;
});

watch(rows, () => {
    if (!navigable.value.some(({ index }) => index === activeIndex.value)) {
        activeIndex.value = navigable.value[0]?.index ?? 0;
    }
});

onMounted(() => document.addEventListener('mousedown', onDocumentPointer));
onBeforeUnmount(() => document.removeEventListener('mousedown', onDocumentPointer));
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div
            :id="id"
            ref="trigger"
            role="combobox"
            tabindex="0"
            aria-haspopup="listbox"
            :aria-expanded="open"
            :aria-controls="`${id}-listbox`"
            :aria-describedby="describedBy"
            :aria-invalid="Boolean(error) || undefined"
            :aria-disabled="disabled || undefined"
            :class="['field-shell flex cursor-pointer items-center gap-2 py-1 pl-3 pr-2 text-sm', size === 'sm' ? 'min-h-8' : 'min-h-10', disabled ? 'cursor-not-allowed' : '']"
            @click="open ? close() : openPanel()"
            @keydown="onTriggerKeydown"
        >
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1">
                <template v-if="multiple && hasSelection">
                    <Chip v-for="option in selectedOptions" :key="option.value" removable :disabled="disabled" @remove="removeValue(option.value)">{{ option.label }}</Chip>
                </template>
                <slot v-else-if="hasSelection" name="selected" :option="selectedOptions[0]">
                    <span class="truncate text-slate-900">{{ selectedOptions[0].label }}</span>
                </slot>
                <span v-else class="truncate text-slate-400">{{ shownPlaceholder }}</span>
            </div>
            <button
                v-if="canClear && hasSelection && !disabled"
                type="button"
                tabindex="-1"
                class="focus-ring flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                aria-label="Limpar seleção"
                @click="clearAll"
            >
                <Icon name="x" :size="14" />
            </button>
            <Icon v-if="loading" name="loader" :size="16" class="animate-spin text-slate-400" />
            <Icon v-else name="chevrons-up-down" :size="16" class="shrink-0 text-slate-400" />
        </div>

        <Teleport to="body">
            <div
                v-if="open"
                ref="panel"
                tabindex="-1"
                :style="floatingStyle"
                :class="['z-[70] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg outline-none animate-ds-menu', placement === 'top' ? 'origin-bottom' : 'origin-top']"
                @keydown="onPanelKeydown"
            >
                <div v-if="isSearchable" class="flex items-center gap-2 border-b border-slate-100 px-3">
                    <Icon name="search" :size="15" class="text-slate-400" />
                    <input
                        ref="searchInput"
                        v-model="query"
                        type="text"
                        :placeholder="searchPlaceholder"
                        role="searchbox"
                        :aria-controls="`${id}-listbox`"
                        :aria-activedescendant="rows[activeIndex] ? `${id}-row-${activeIndex}` : undefined"
                        autocomplete="off"
                        class="h-10 min-w-0 flex-1 border-0 bg-transparent text-sm text-slate-900 outline-none placeholder:text-slate-400"
                    />
                    <Icon v-if="loading" name="loader" :size="15" class="animate-spin text-slate-400" />
                </div>

                <div v-if="multiple && (selectAll || maxItems)" class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-3 py-1.5 text-xs text-slate-500">
                    <span class="tabular-nums">{{ selectedValues.length }}{{ maxItems ? ` de ${maxItems}` : '' }} selecionado(s)</span>
                    <button v-if="selectAll" type="button" class="focus-ring rounded font-semibold text-blue-700 hover:underline" @click="toggleAll">
                        {{ listOptions.filter((o) => !o.disabled).every(isSelected) ? 'Limpar todos' : 'Selecionar todos' }}
                    </button>
                </div>

                <ul :id="`${id}-listbox`" ref="listElement" role="listbox" :aria-multiselectable="multiple || undefined" class="min-h-0 flex-1 overflow-y-auto p-1">
                    <template v-for="(row, index) in rows" :key="row.key">
                        <li v-if="row.kind === 'group'" role="presentation" class="px-2.5 pb-1 pt-2 text-xs font-semibold text-slate-400">{{ row.label }}</li>
                        <li
                            v-else-if="row.kind === 'option'"
                            :id="`${id}-row-${index}`"
                            role="option"
                            :aria-selected="isSelected(row.option)"
                            :aria-disabled="isDisabled(row.option) || undefined"
                            :data-active="activeIndex === index"
                            :class="[
                                'flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-sm',
                                activeIndex === index ? 'bg-slate-100' : '',
                                isDisabled(row.option) ? 'cursor-not-allowed opacity-45' : '',
                            ]"
                            @mouseenter="!isDisabled(row.option) && (activeIndex = index)"
                            @mousedown.prevent
                            @click="toggle(row.option)"
                        >
                            <span
                                v-if="multiple"
                                :class="['flex h-4 w-4 shrink-0 items-center justify-center rounded border transition', isSelected(row.option) ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white']"
                            >
                                <Icon v-if="isSelected(row.option)" name="check" :size="12" :stroke-width="3" />
                            </span>
                            <slot name="option" :option="row.option" :selected="isSelected(row.option)">
                                <span class="min-w-0 flex-1">
                                    <span :class="['block truncate', isSelected(row.option) ? 'font-semibold text-slate-900' : 'text-slate-800']">{{ row.option.label }}</span>
                                    <span v-if="row.option.description" class="block truncate text-xs text-slate-500">{{ row.option.description }}</span>
                                </span>
                            </slot>
                            <Icon v-if="!multiple && isSelected(row.option)" name="check" :size="16" class="shrink-0 text-blue-600" />
                        </li>
                        <li
                            v-else
                            :id="`${id}-row-${index}`"
                            role="option"
                            :data-active="activeIndex === index"
                            :class="['flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-sm font-medium text-blue-700', activeIndex === index ? 'bg-blue-50' : '']"
                            @mouseenter="activeIndex = index"
                            @mousedown.prevent
                            @click="create"
                        >
                            <Icon name="plus" :size="15" />
                            Criar “{{ query.trim() }}”
                        </li>
                    </template>
                    <li v-if="rows.length === 0" class="px-3 py-6 text-center text-sm text-slate-500" role="presentation">
                        <template v-if="loading">Buscando…</template>
                        <template v-else>{{ emptyText }}</template>
                    </li>
                </ul>
            </div>
        </Teleport>
    </FieldWrapper>
</template>
