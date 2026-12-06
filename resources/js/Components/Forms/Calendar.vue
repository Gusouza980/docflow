<script setup>
/*
 * Month grid used by DatePicker and DateRangePicker.
 * single: modelValue = 'YYYY-MM-DD' | ''   range: modelValue = { start, end }
 */
import { computed, nextTick, ref, watch } from 'vue';
import Icon from '../Icons/Icon.vue';
import { MONTHS, WEEKDAYS, addDays, isSameDay, parseISO, toISO } from '../../lib/date';

const props = defineProps({
    modelValue: { type: [String, Object], default: '' },
    mode: { type: String, default: 'single' },
    min: { type: String, default: null },
    max: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue', 'pick']);

const today = new Date();
const anchor = computed(() => parseISO(props.mode === 'range' ? props.modelValue?.start : props.modelValue) ?? today);
const viewYear = ref(anchor.value.getFullYear());
const viewMonth = ref(anchor.value.getMonth());
const focusDate = ref(toISO(anchor.value));
const hovered = ref(null);
const grid = ref(null);

const minDate = computed(() => parseISO(props.min));
const maxDate = computed(() => parseISO(props.max));

const cells = computed(() => {
    const first = new Date(viewYear.value, viewMonth.value, 1);
    const start = addDays(first, -first.getDay());

    return Array.from({ length: 42 }, (_, index) => {
        const date = addDays(start, index);

        return { date, iso: toISO(date), outside: date.getMonth() !== viewMonth.value };
    });
});

const selectedStart = computed(() => parseISO(props.mode === 'range' ? props.modelValue?.start : props.modelValue));
const selectedEnd = computed(() => (props.mode === 'range' ? parseISO(props.modelValue?.end) : null));

function disabled(date) {
    return Boolean((minDate.value && date < minDate.value) || (maxDate.value && date > maxDate.value));
}

function inRange(date) {
    if (props.mode !== 'range' || !selectedStart.value) {
        return false;
    }

    const end = selectedEnd.value ?? (hovered.value ? parseISO(hovered.value) : null);

    if (!end) {
        return false;
    }

    const [from, to] = end < selectedStart.value ? [end, selectedStart.value] : [selectedStart.value, end];

    return date >= from && date <= to;
}

function isEdge(date) {
    return isSameDay(date, selectedStart.value) || isSameDay(date, selectedEnd.value);
}

function shiftMonth(step) {
    const next = new Date(viewYear.value, viewMonth.value + step, 1);

    viewYear.value = next.getFullYear();
    viewMonth.value = next.getMonth();
}

function pick(cell) {
    if (disabled(cell.date)) {
        return;
    }

    focusDate.value = cell.iso;

    if (props.mode === 'range') {
        const current = props.modelValue ?? {};

        if (!current.start || current.end) {
            emit('update:modelValue', { start: cell.iso, end: '' });
        } else if (cell.iso < current.start) {
            emit('update:modelValue', { start: cell.iso, end: current.start });
            emit('pick');
        } else {
            emit('update:modelValue', { start: current.start, end: cell.iso });
            emit('pick');
        }

        return;
    }

    emit('update:modelValue', cell.iso);
    emit('pick');
}

function moveFocus(days) {
    const next = addDays(parseISO(focusDate.value) ?? today, days);

    focusDate.value = toISO(next);
    viewYear.value = next.getFullYear();
    viewMonth.value = next.getMonth();
    nextTick(() => grid.value?.querySelector(`[data-date="${focusDate.value}"]`)?.focus());
}

function onKeydown(event) {
    const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

    if (event.key in steps) {
        event.preventDefault();
        moveFocus(steps[event.key]);
    } else if (event.key === 'PageDown' || event.key === 'PageUp') {
        event.preventDefault();
        const date = parseISO(focusDate.value) ?? today;

        moveFocus(Math.round((new Date(date.getFullYear(), date.getMonth() + (event.key === 'PageDown' ? 1 : -1), date.getDate()) - date) / 86400000));
    }
}

watch(() => props.modelValue, () => {
    const date = selectedStart.value;

    if (date && (date.getMonth() !== viewMonth.value || date.getFullYear() !== viewYear.value)) {
        viewYear.value = date.getFullYear();
        viewMonth.value = date.getMonth();
    }
});
</script>

<template>
    <div class="w-[19rem] select-none p-3" @mouseleave="hovered = null">
        <div class="mb-2 flex items-center justify-between">
            <button type="button" class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Mês anterior" @click="shiftMonth(-1)">
                <Icon name="chevron-left" :size="16" />
            </button>
            <p class="text-sm font-semibold text-slate-900 first-letter:uppercase" aria-live="polite">{{ MONTHS[viewMonth] }} de {{ viewYear }}</p>
            <button type="button" class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Próximo mês" @click="shiftMonth(1)">
                <Icon name="chevron-right" :size="16" />
            </button>
        </div>

        <div class="grid grid-cols-7 text-center text-xs font-medium text-slate-400" aria-hidden="true">
            <span v-for="(day, index) in WEEKDAYS" :key="index" class="py-1">{{ day }}</span>
        </div>

        <div ref="grid" class="grid grid-cols-7 gap-y-0.5" role="grid" @keydown="onKeydown">
            <button
                v-for="cell in cells"
                :key="cell.iso"
                type="button"
                role="gridcell"
                :data-date="cell.iso"
                :tabindex="cell.iso === focusDate ? 0 : -1"
                :disabled="disabled(cell.date)"
                :aria-selected="isEdge(cell.date) || (mode === 'single' && isSameDay(cell.date, selectedStart))"
                :aria-current="isSameDay(cell.date, today) ? 'date' : undefined"
                :class="[
                    'focus-ring relative flex h-9 items-center justify-center text-sm tabular-nums transition',
                    inRange(cell.date) && !isEdge(cell.date) ? 'bg-blue-50 text-blue-800' : '',
                    isEdge(cell.date) || (mode === 'single' && isSameDay(cell.date, selectedStart))
                        ? 'rounded-lg bg-blue-600 font-semibold text-white shadow-sm'
                        : cell.outside ? 'rounded-lg text-slate-300 hover:bg-slate-100' : 'rounded-lg text-slate-800 hover:bg-slate-100',
                    disabled(cell.date) ? 'pointer-events-none opacity-30' : '',
                    isSameDay(cell.date, today) && !isEdge(cell.date) ? 'font-bold text-blue-700 ring-1 ring-inset ring-blue-200' : '',
                ]"
                @click="pick(cell)"
                @mouseenter="hovered = cell.iso"
            >
                {{ cell.date.getDate() }}
            </button>
        </div>
    </div>
</template>
