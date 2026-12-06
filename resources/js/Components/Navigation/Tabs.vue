<script setup>
/* tabs: { value, label, count? }. variant: underline (pages) | pills (inside cards). */
defineProps({
    tabs: { type: Array, required: true },
    modelValue: { type: String, required: true },
    variant: { type: String, default: 'underline' },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div>
        <div :class="variant === 'pills' ? 'inline-flex gap-1 rounded-xl bg-slate-100 p-1' : 'flex gap-1 overflow-x-auto border-b border-slate-200'" role="tablist">
            <button
                v-for="tab in tabs"
                :key="tab.value"
                type="button"
                role="tab"
                :aria-selected="modelValue === tab.value"
                :class="[
                    'focus-ring inline-flex shrink-0 items-center gap-2 whitespace-nowrap text-sm font-medium transition',
                    variant === 'pills'
                        ? ['rounded-lg px-3 py-1.5', modelValue === tab.value ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800']
                        : ['-mb-px border-b-2 px-3 py-2.5', modelValue === tab.value ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800'],
                ]"
                @click="$emit('update:modelValue', tab.value)"
            >
                {{ tab.label }}
                <span v-if="tab.count !== undefined && tab.count !== null" :class="['rounded-full px-1.5 text-xs tabular-nums', modelValue === tab.value ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500']">{{ tab.count }}</span>
            </button>
        </div>
        <div class="pt-4">
            <slot />
        </div>
    </div>
</template>
