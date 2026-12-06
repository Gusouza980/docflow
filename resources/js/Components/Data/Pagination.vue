<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '../Icons/Icon.vue';

const props = defineProps({
    currentPage: { type: Number, default: 1 },
    totalPages: { type: Number, default: 1 },
    perPage: { type: Number, default: 15 },
    total: { type: Number, default: null },
    /** Visit the same URL with ?page=N through Inertia. Disable to handle @change yourself. */
    navigate: { type: Boolean, default: true },
});

const emit = defineEmits(['change']);

function go(page) {
    emit('change', page);

    if (props.navigate) {
        const query = Object.fromEntries(new URLSearchParams(window.location.search));

        router.get(window.location.pathname, { ...query, page }, { preserveScroll: true, preserveState: true });
    }
}

/** Window of page numbers with ellipses: 1 … 4 5 [6] 7 8 … 20 */
const pages = computed(() => {
    const { currentPage: current, totalPages: last } = props;
    const wanted = new Set([1, last, current - 1, current, current + 1]);
    const list = [...wanted].filter((page) => page >= 1 && page <= last).sort((a, b) => a - b);

    return list.flatMap((page, index) => (index > 0 && page - list[index - 1] > 1 ? ['…', page] : [page]));
});
</script>

<template>
    <nav v-if="totalPages > 1" class="flex flex-col gap-3 border-t border-slate-100 bg-white px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between" aria-label="Paginação">
        <p class="text-slate-500 tabular-nums">
            <template v-if="total !== null">{{ total }} registros · </template>página {{ currentPage }} de {{ totalPages }}
        </p>
        <div class="flex items-center gap-1">
            <button type="button" :disabled="currentPage <= 1" class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40" aria-label="Página anterior" @click="go(currentPage - 1)">
                <Icon name="chevron-left" :size="16" />
            </button>
            <template v-for="(page, index) in pages" :key="`${page}-${index}`">
                <span v-if="page === '…'" class="px-1 text-slate-400">…</span>
                <button v-else type="button" :aria-current="page === currentPage ? 'page' : undefined" :class="['focus-ring h-8 min-w-8 rounded-lg px-2 text-sm font-medium tabular-nums', page === currentPage ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100']" @click="go(page)">{{ page }}</button>
            </template>
            <button type="button" :disabled="currentPage >= totalPages" class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40" aria-label="Próxima página" @click="go(currentPage + 1)">
                <Icon name="chevron-right" :size="16" />
            </button>
        </div>
    </nav>
</template>
