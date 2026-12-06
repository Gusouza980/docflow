<script setup>
/* Drag-and-drop file picker. v-model: File | File[] | null (array when `multiple`). */
import { computed, ref } from 'vue';
import FieldWrapper from './FieldWrapper.vue';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    modelValue: { type: [Object, Array], default: null },
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx' },
    maxSizeMb: { type: Number, default: 10 },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'reject']);

const dragging = ref(false);
const input = ref(null);
const localError = ref(null);

const files = computed(() => (props.multiple ? (props.modelValue ?? []) : props.modelValue ? [props.modelValue] : []));
const acceptedLabel = computed(() => props.accept.split(',').map((ext) => ext.replace('.', '').toUpperCase()).join(', '));

function size(bytes) {
    return bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function accepts(file) {
    const extension = `.${file.name.split('.').pop().toLowerCase()}`;

    return props.accept.split(',').map((item) => item.trim().toLowerCase()).includes(extension);
}

function take(list) {
    localError.value = null;
    const accepted = [];

    [...list].forEach((file) => {
        if (!accepts(file)) {
            localError.value = `“${file.name}” não é um tipo aceito (${acceptedLabel.value}).`;
        } else if (file.size > props.maxSizeMb * 1048576) {
            localError.value = `“${file.name}” passa de ${props.maxSizeMb} MB.`;
        } else {
            accepted.push(file);
        }
    });

    if (localError.value) {
        emit('reject', localError.value);
    }

    if (accepted.length === 0) {
        return;
    }

    emit('update:modelValue', props.multiple ? [...files.value, ...accepted] : accepted[0]);
}

function onDrop(event) {
    dragging.value = false;

    if (!props.disabled) {
        take(event.dataTransfer.files);
    }
}

function remove(index) {
    if (props.multiple) {
        emit('update:modelValue', files.value.filter((_, i) => i !== index));
    } else {
        emit('update:modelValue', null);
    }

    if (input.value) {
        input.value.value = '';
    }
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :hint="hint" :error="error ?? localError" :required="required" :optional="optional">
        <div
            :class="['rounded-xl border-2 border-dashed px-4 py-6 text-center transition', dragging ? 'border-blue-500 bg-blue-50' : 'border-slate-300 bg-slate-50/60 hover:border-slate-400', disabled ? 'opacity-55' : '']"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm ring-1 ring-slate-200"><Icon name="upload" :size="18" /></span>
            <p class="mt-2 text-sm text-slate-700">
                Arraste {{ multiple ? 'os arquivos' : 'o arquivo' }} aqui ou
                <button type="button" :disabled="disabled" class="focus-ring rounded font-semibold text-blue-700 hover:underline" @click="input.click()">escolha no computador</button>
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ acceptedLabel }} · até {{ maxSizeMb }} MB</p>
            <input :id="id" ref="input" type="file" class="sr-only" :multiple="multiple" :accept="accept" :disabled="disabled" @change="take($event.target.files)" />
        </div>

        <ul v-if="files.length" class="grid gap-1.5">
            <li v-for="(file, index) in files" :key="`${file.name}-${index}`" class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><Icon name="file-text" :size="16" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-slate-800">{{ file.name }}</span>
                    <span class="text-xs tabular-nums text-slate-500">{{ size(file.size) }}</span>
                </span>
                <button type="button" class="focus-ring flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-600" :aria-label="`Remover ${file.name}`" @click="remove(index)">
                    <Icon name="x" :size="14" />
                </button>
            </li>
        </ul>
    </FieldWrapper>
</template>
