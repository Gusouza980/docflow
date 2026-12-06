<script setup>
import Icon from '../Icons/Icon.vue';

defineProps({
    id: { type: String, required: true },
    label: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
    optional: { type: Boolean, default: false },
    /** Render the label for assistive tech only (dense layouts such as table rows). */
    hideLabel: { type: Boolean, default: false },
});
</script>

<template>
    <div class="grid min-w-0 grid-cols-1 content-start gap-1.5">
        <label v-if="label" :for="id" :class="['flex items-center gap-1 text-[13px] font-medium text-slate-700', hideLabel ? 'sr-only' : '']">
            {{ label }}
            <span v-if="required" class="text-red-500" aria-hidden="true">*</span>
            <span v-else-if="optional" class="font-normal text-slate-400">(opcional)</span>
        </label>
        <slot :described-by="error ? `${id}-error` : hint ? `${id}-hint` : undefined" />
        <p v-if="error" :id="`${id}-error`" class="flex items-start gap-1 text-xs font-medium text-red-600" role="alert">
            <Icon name="alert" :size="13" class="mt-px" />
            <span>{{ error }}</span>
        </p>
        <p v-else-if="hint" :id="`${id}-hint`" class="text-xs text-slate-500">{{ hint }}</p>
    </div>
</template>
