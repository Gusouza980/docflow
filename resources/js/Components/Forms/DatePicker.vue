<script setup>
/*
 * DatePicker — type "25122026" or pick from the calendar.
 * v-model is ISO `YYYY-MM-DD` (empty string when unset); the user sees dd/mm/aaaa.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import FieldWrapper from './FieldWrapper.vue';
import Calendar from './Calendar.vue';
import Icon from '../Icons/Icon.vue';
import { addDays, formatBR, maskBR, parseBR, toISO } from '../../lib/date';
import { useFloating } from '../../composables/useFloating';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: String, default: '' },
    min: { type: String, default: null },
    max: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    clearable: { type: Boolean, default: true },
    hideLabel: { type: Boolean, default: false },
    /** Quick picks shown under the calendar: today / tomorrow / +7 / +30 days. */
    shortcuts: { type: Boolean, default: true },
    placeholder: { type: String, default: 'dd/mm/aaaa' },
});

const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const text = ref(formatBR(props.modelValue));
const field = ref(null);
const panel = ref(null);
const input = ref(null);
const { style: floatingStyle } = useFloating(field, panel, open, { minWidth: 304 });

const quick = computed(() => [
    ['Hoje', 0],
    ['Amanhã', 1],
    ['Em 7 dias', 7],
    ['Em 30 dias', 30],
]);

watch(() => props.modelValue, (value) => {
    if (parseBR(text.value) !== value) {
        text.value = formatBR(value);
    }
});

function onInput(event) {
    const masked = maskBR(event.target.value);

    text.value = masked;
    event.target.value = masked;

    if (masked === '') {
        emit('update:modelValue', '');
    } else {
        const iso = parseBR(masked);

        if (iso) {
            emit('update:modelValue', iso);
        }
    }
}

function onBlur() {
    // Revert half-typed or invalid text to the last valid value.
    if (parseBR(text.value) === null && text.value !== '') {
        text.value = formatBR(props.modelValue);
    }
}

function pickQuick(days) {
    emit('update:modelValue', toISO(addDays(new Date(), days)));
    close();
}

function close() {
    open.value = false;
    nextTick(() => input.value?.focus());
}

function clear() {
    text.value = '';
    emit('update:modelValue', '');
    input.value?.focus();
}

function onKeydown(event) {
    if (event.key === 'ArrowDown' && !open.value) {
        event.preventDefault();
        open.value = true;
    } else if (event.key === 'Escape' && open.value) {
        event.preventDefault();
        close();
    }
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
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error" :required="required" :optional="optional" :hide-label="hideLabel" v-slot="{ describedBy }">
        <div ref="field" class="field-shell flex min-h-10 items-center" :aria-invalid="Boolean(error) || undefined" :aria-disabled="disabled || undefined">
            <input
                :id="id"
                ref="input"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                maxlength="10"
                :value="text"
                :placeholder="placeholder"
                :disabled="disabled"
                :aria-describedby="describedBy"
                :aria-invalid="Boolean(error) || undefined"
                class="min-w-0 flex-1 border-0 bg-transparent py-2 pl-3 text-sm tabular-nums text-slate-900 outline-none placeholder:text-slate-400 disabled:cursor-not-allowed"
                @input="onInput"
                @blur="onBlur"
                @keydown="onKeydown"
            />
            <button
                v-if="clearable && modelValue && !disabled"
                type="button"
                class="focus-ring flex h-6 w-6 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                aria-label="Limpar data"
                @click="clear"
            >
                <Icon name="x" :size="14" />
            </button>
            <button
                type="button"
                :disabled="disabled"
                class="focus-ring mr-1 flex h-8 w-8 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:pointer-events-none"
                aria-label="Abrir calendário"
                :aria-expanded="open"
                @click="open = !open"
            >
                <Icon name="calendar" :size="16" />
            </button>
        </div>

        <Teleport to="body">
            <div v-if="open" ref="panel" :style="floatingStyle" class="z-[70] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg animate-ds-menu" role="dialog" aria-label="Calendário">
                <Calendar :model-value="modelValue" :min="min" :max="max" @update:model-value="emit('update:modelValue', $event)" @pick="close" />
                <div v-if="shortcuts" class="flex flex-wrap gap-1.5 border-t border-slate-100 bg-slate-50/70 px-3 py-2">
                    <button
                        v-for="[labelText, days] in quick"
                        :key="labelText"
                        type="button"
                        class="focus-ring rounded-md bg-white px-2 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200 hover:bg-blue-50 hover:text-blue-700 hover:ring-blue-200"
                        @click="pickQuick(days)"
                    >
                        {{ labelText }}
                    </button>
                </div>
            </div>
        </Teleport>
    </FieldWrapper>
</template>
