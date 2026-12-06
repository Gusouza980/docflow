<script setup>
/*
 * Action menu. items: { label, icon?, danger?, disabled?, href?, method?, onClick?, separator? }
 * `href` navigates through Inertia; `onClick` runs the callback; both emit `select`.
 */
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '../Icons/Icon.vue';
import { useFloating } from '../../composables/useFloating';

const props = defineProps({
    label: { type: String, default: 'Ações' },
    items: { type: Array, default: () => [] },
    align: { type: String, default: 'end' },
    /** Show only a "more" icon button (for table rows). */
    iconOnly: { type: Boolean, default: false },
    ariaLabel: { type: String, default: 'Mais ações' },
});

const emit = defineEmits(['select']);

const open = ref(false);
const trigger = ref(null);
const panel = ref(null);
const active = ref(-1);
const { style } = useFloating(trigger, panel, open, { align: props.align, minWidth: 208 });

const actionable = () => props.items.map((item, index) => ({ item, index })).filter(({ item }) => !item.separator && !item.disabled);

function show() {
    open.value = true;
    active.value = actionable()[0]?.index ?? -1;
}

watch(() => style.value.visibility, (visibility) => {
    if (visibility === 'visible' && open.value) {
        panel.value?.focus({ preventScroll: true });
    }
}, { flush: 'post' });

function hide(returnFocus = true) {
    open.value = false;

    if (returnFocus) {
        nextTick(() => trigger.value?.querySelector('button')?.focus());
    }
}

function choose(item) {
    if (item.disabled) {
        return;
    }

    hide();
    emit('select', item);
    item.onClick?.();

    if (item.href) {
        router.visit(item.href, { method: item.method ?? 'get' });
    }
}

function onKeydown(event) {
    const list = actionable();
    const position = list.findIndex(({ index }) => index === active.value);

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const next = (position + (event.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length;

        active.value = list[next].index;
    } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();

        if (props.items[active.value]) {
            choose(props.items[active.value]);
        }
    } else if (event.key === 'Escape') {
        event.preventDefault();
        hide();
    } else if (event.key === 'Tab') {
        hide(false);
    }
}

function onPointer(event) {
    if (open.value && !trigger.value?.contains(event.target) && !panel.value?.contains(event.target)) {
        hide(false);
    }
}

onMounted(() => document.addEventListener('mousedown', onPointer));
onBeforeUnmount(() => document.removeEventListener('mousedown', onPointer));
</script>

<template>
    <div ref="trigger" class="relative inline-block text-left">
        <slot name="trigger" :open="open" :toggle="() => (open ? hide() : show())">
            <button
                v-if="iconOnly"
                type="button"
                class="focus-ring inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                :aria-label="ariaLabel"
                aria-haspopup="menu"
                :aria-expanded="open"
                @click="open ? hide() : show()"
            >
                <Icon name="more" :size="18" />
            </button>
            <button
                v-else
                type="button"
                class="focus-ring inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 shadow-xs transition hover:bg-slate-50"
                aria-haspopup="menu"
                :aria-expanded="open"
                @click="open ? hide() : show()"
            >
                {{ label }}
                <Icon name="chevron-down" :size="15" class="text-slate-400" />
            </button>
        </slot>

        <Teleport to="body">
            <div v-if="open" ref="panel" role="menu" tabindex="-1" :style="style" class="z-[70] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg outline-none animate-ds-menu" @keydown="onKeydown">
                <template v-for="(item, index) in items" :key="item.label ?? index">
                    <div v-if="item.separator" class="my-1 h-px bg-slate-100" role="separator" />
                    <button
                        v-else
                        type="button"
                        role="menuitem"
                        :disabled="item.disabled"
                        :class="[
                            'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-45',
                            item.danger ? 'text-red-600' : 'text-slate-700',
                            active === index ? (item.danger ? 'bg-red-50' : 'bg-slate-100') : '',
                        ]"
                        @mouseenter="active = index"
                        @click="choose(item)"
                    >
                        <Icon v-if="item.icon" :name="item.icon" :size="16" :class="item.danger ? 'text-red-500' : 'text-slate-400'" />
                        {{ item.label }}
                    </button>
                </template>
            </div>
        </Teleport>
    </div>
</template>
