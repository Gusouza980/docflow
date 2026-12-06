<script setup>
/* Period picker. v-model: { start: 'YYYY-MM-DD', end: 'YYYY-MM-DD' } (either may be ''). */
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import FieldWrapper from './FieldWrapper.vue';
import Calendar from './Calendar.vue';
import Icon from '../Icons/Icon.vue';
import { addDays, formatBR, toISO } from '../../lib/date';
import { useFloating } from '../../composables/useFloating';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: Object, default: () => ({ start: '', end: '' }) },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
    placeholder: { type: String, default: 'Selecione o período' },
});

const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const field = ref(null);
const panel = ref(null);
const button = ref(null);
const { style: floatingStyle } = useFloating(field, panel, open, { minWidth: 304 });

const display = computed(() => {
    const { start, end } = props.modelValue ?? {};

    if (start && end) {
        return `${formatBR(start)} – ${formatBR(end)}`;
    }

    return start ? `${formatBR(start)} – …` : '';
});

const presets = [
    ['Hoje', () => [new Date(), new Date()]],
    ['Últimos 7 dias', () => [addDays(new Date(), -6), new Date()]],
    ['Últimos 30 dias', () => [addDays(new Date(), -29), new Date()]],
    ['Este mês', () => [new Date(new Date().getFullYear(), new Date().getMonth(), 1), new Date()]],
    ['Mês passado', () => [new Date(new Date().getFullYear(), new Date().getMonth() - 1, 1), new Date(new Date().getFullYear(), new Date().getMonth(), 0)]],
];

function applyPreset(factory) {
    const [from, to] = factory();

    emit('update:modelValue', { start: toISO(from), end: toISO(to) });
    close();
}

function close() {
    open.value = false;
    nextTick(() => button.value?.focus());
}

function onPointer(event) {
    if (open.value && !field.value?.contains(event.target) && !panel.value?.contains(event.target)) {
        open.value = false;
    }
}

onMounted(() => document.addEventListener('mousedown', onPointer));
onBeforeUnmount(() => document.removeEventListener('mousedown', onPointer));
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel">
        <div ref="field" class="field-shell flex min-h-10 items-center" :aria-invalid="Boolean(error) || undefined" :aria-disabled="disabled || undefined">
            <button
                :id="id"
                ref="button"
                type="button"
                :disabled="disabled"
                class="focus-ring flex h-full min-h-10 min-w-0 flex-1 items-center gap-2 rounded-lg px-3 text-left text-sm disabled:cursor-not-allowed"
                :aria-expanded="open"
                aria-haspopup="dialog"
                @click="open = !open"
            >
                <Icon name="calendar" :size="16" class="text-slate-400" />
                <span :class="['truncate tabular-nums', display ? 'text-slate-900' : 'text-slate-400']">{{ display || placeholder }}</span>
            </button>
            <button v-if="display && !disabled" type="button" class="focus-ring mr-1 flex h-6 w-6 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Limpar período" @click="emit('update:modelValue', { start: '', end: '' })">
                <Icon name="x" :size="14" />
            </button>
        </div>

        <Teleport to="body">
            <div v-if="open" ref="panel" :style="floatingStyle" class="z-[70] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg animate-ds-menu" role="dialog" aria-label="Selecionar período" @keydown.esc.prevent="close">
                <Calendar mode="range" :model-value="modelValue" @update:model-value="emit('update:modelValue', $event)" @pick="close" />
                <div class="flex flex-wrap gap-1.5 border-t border-slate-100 bg-slate-50/70 px-3 py-2">
                    <button v-for="[labelText, factory] in presets" :key="labelText" type="button" class="focus-ring rounded-md bg-white px-2 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200 hover:bg-blue-50 hover:text-blue-700 hover:ring-blue-200" @click="applyPreset(factory)">
                        {{ labelText }}
                    </button>
                </div>
            </div>
        </Teleport>
    </FieldWrapper>
</template>
