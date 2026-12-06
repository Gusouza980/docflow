<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '../Icons/Icon.vue';

defineProps({
    groups: { type: Array, default: () => [] },
    active: { type: String, default: null },
    collapsed: { type: Boolean, default: false },
});
</script>

<template>
    <nav class="sticky top-0 flex h-screen flex-col border-r border-slate-200 bg-white px-3 py-4" aria-label="Navegação principal">
        <Link href="/plataforma/my-day" class="focus-ring mb-5 flex items-center gap-2.5 rounded-lg px-2 py-1.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-gradient-to-br from-blue-500 to-blue-700 text-sm font-bold text-white shadow-sm shadow-blue-900/25">D</span>
            <span v-if="!collapsed" class="text-[17px] font-semibold tracking-tight text-slate-900">Docflow</span>
        </Link>

        <div class="-mx-1 flex-1 overflow-y-auto px-1">
            <div v-for="group in groups" :key="group.key" class="mb-5">
                <p v-if="!collapsed && group.label" class="px-2.5 pb-1.5 text-xs font-medium text-slate-400">{{ group.label }}</p>
                <Link
                    v-for="item in group.items"
                    :key="item.key"
                    :href="item.href ?? '#'"
                    prefetch
                    :aria-current="active === item.key ? 'page' : undefined"
                    :class="[
                        'focus-ring group relative mb-0.5 flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition',
                        active === item.key ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    ]"
                >
                    <span v-if="active === item.key" class="absolute -left-3 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-blue-600" aria-hidden="true" />
                    <Icon :name="item.icon ?? 'layers'" :size="18" :class="active === item.key ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600'" />
                    <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                </Link>
            </div>
        </div>

        <div class="mt-2 border-t border-slate-100 pt-3">
            <Link href="/plataforma/logout" method="post" as="button" type="button" class="focus-ring flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                <Icon name="logout" :size="18" class="text-slate-400" />
                <span v-if="!collapsed">Sair</span>
            </Link>
        </div>
    </nav>
</template>
