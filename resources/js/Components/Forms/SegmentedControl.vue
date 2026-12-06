<script setup>
/* Compact single choice for 2–5 short options (priority, channel, view mode). */
import { ref } from 'vue';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, required: true },
    label: { type: String, default: null },
    id: { type: String, default: null },
    size: { type: String, default: 'md' },
    block: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);
const root = ref(null);

function onKeydown(event) {
    const enabled = props.options.filter((option) => !option.disabled);
    const index = enabled.findIndex((option) => String(option.value) === String(props.modelValue));
    const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];

    if (!step || enabled.length === 0) {
        return;
    }

    event.preventDefault();

    const next = enabled[(index + step + enabled.length) % enabled.length];

    emit('update:modelValue', next.value);
    root.value?.querySelector(`[data-value="${CSS.escape(String(next.value))}"]`)?.focus();
}

const tones = {
    danger: 'text-red-700',
    warning: 'text-amber-700',
    success: 'text-emerald-700',
};
</script>

<template>
    <div class="grid gap-1.5">
        <span v-if="label" :id="id ? `${id}-label` : undefined" class="text-[13px] font-medium text-slate-700">{{ label }}</span>
        <div
            :id="id"
            ref="root"
            role="radiogroup"
            :aria-labelledby="id && label ? `${id}-label` : undefined"
            :class="['inline-flex rounded-lg bg-slate-100 p-0.5 ring-1 ring-inset ring-slate-200', block ? 'flex w-full' : '']"
            @keydown="onKeydown"
        >
            <button
                v-for="option in options"
                :key="option.value"
                type="button"
                role="radio"
                :data-value="option.value"
                :aria-checked="String(modelValue) === String(option.value)"
                :tabindex="String(modelValue) === String(option.value) ? 0 : -1"
                :disabled="disabled || option.disabled"
                :class="[
                    'focus-ring inline-flex items-center justify-center gap-1.5 rounded-md font-medium transition duration-100 disabled:cursor-not-allowed disabled:opacity-50',
                    block ? 'flex-1' : '',
                    size === 'sm' ? 'h-7 px-2.5 text-xs' : 'h-8 px-3 text-[13px]',
                    String(modelValue) === String(option.value)
                        ? `bg-white shadow-sm ring-1 ring-slate-200 ${tones[option.tone] ?? 'text-slate-900'}`
                        : 'text-slate-500 hover:text-slate-800',
                ]"
                @click="emit('update:modelValue', option.value)"
            >
                <Icon v-if="option.icon" :name="option.icon" :size="14" />
                {{ option.label }}
            </button>
        </div>
        <p v-if="error" class="text-xs font-medium text-red-600" role="alert">{{ error }}</p>
    </div>
</template>
