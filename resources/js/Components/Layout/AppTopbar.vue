<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Avatar from '../UI/Avatar.vue';
import Icon from '../Icons/Icon.vue';
import NotificationBell from './NotificationBell.vue';
import SearchInput from '../Forms/SearchInput.vue';
import Breadcrumbs from '../Navigation/Breadcrumbs.vue';

const query = ref('');

function search() {
    const term = query.value.trim();

    if (term === '') {
        return;
    }

    router.get('/plataforma/search', { q: term });
}

defineProps({
    title: { type: String, required: true },
    breadcrumbs: { type: Array, default: () => [] },
    organization: { type: String, default: 'Docflow Office' },
    user: { type: Object, default: () => ({ name: 'Ana Costa', email: 'ana@example.com' }) },
});

defineEmits(['menu']);
</script>

<template>
    <header class="sticky top-0 z-30 flex min-h-16 items-center gap-3 border-b border-slate-200/80 bg-white/85 px-4 backdrop-blur supports-[backdrop-filter]:bg-white/75 sm:px-6 lg:px-8">
        <button type="button" class="focus-ring -ml-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Abrir menu" @click="$emit('menu')">
            <Icon name="menu" :size="20" />
        </button>

        <div class="min-w-0 flex-1 py-2">
            <Breadcrumbs v-if="breadcrumbs.length" :items="breadcrumbs" class="hidden sm:flex" />
            <h1 class="truncate text-[17px] font-semibold tracking-tight text-slate-900">{{ title }}</h1>
        </div>

        <form class="hidden w-72 md:block" role="search" @submit.prevent="search">
            <SearchInput v-model="query" placeholder="Buscar clientes e tarefas" label="Busca global" />
        </form>

        <Link href="/plataforma/organizations" class="focus-ring hidden h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 xl:inline-flex">
            <Icon name="building" :size="15" class="text-slate-400" />
            <span class="max-w-40 truncate">{{ organization }}</span>
        </Link>

        <NotificationBell />

        <div class="flex items-center gap-2.5 border-l border-slate-200 pl-3">
            <Avatar :name="user.name" />
            <div class="hidden text-sm leading-tight lg:block">
                <p class="font-semibold text-slate-900">{{ user.name }}</p>
                <p class="max-w-44 truncate text-xs text-slate-500">{{ user.email }}</p>
            </div>
        </div>
    </header>
</template>
