<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import Avatar from '../Components/UI/Avatar.vue';
import Breadcrumbs from '../Components/Navigation/Breadcrumbs.vue';
import ConfirmHost from '../Components/Overlays/ConfirmHost.vue';
import Icon from '../Components/Icons/Icon.vue';
import ToastHost from '../Components/Feedback/ToastHost.vue';
import { useFlashToasts } from '../composables/useFlashToasts';

defineProps({
    title: { type: String, default: 'Docflow Platform' },
    breadcrumbs: { type: Array, default: () => [] },
    activeNav: { type: String, default: null },
});

const page = usePage();

useFlashToasts();

const user = page.props.auth?.user ?? { name: 'Admin', email: '' };

const items = [
    { key: 'dashboard', label: 'Dashboard', icon: 'chart', href: '/admin' },
    { key: 'organizations', label: 'Organizações', icon: 'building', href: '/admin/organizations' },
    { key: 'plans', label: 'Planos', icon: 'layers', href: '/admin/plans' },
    { key: 'invoices', label: 'Faturas', icon: 'receipt', href: '/admin/invoices' },
    { key: 'guides', label: 'Guia de uso', icon: 'file-text', href: '/admin/guides' },
    { key: 'security', label: 'Segurança', icon: 'lock', href: '/admin/security' },
];
</script>

<template>
    <div class="min-h-screen bg-slate-100 text-slate-900">
        <div class="flex items-center justify-center gap-2 border-b border-slate-800 bg-slate-900 px-4 py-2 text-xs font-medium text-slate-300 sm:justify-start">
            <Icon name="shield" :size="13" class="text-violet-400" />
            Ambiente de administração da plataforma — operações entre escritórios
        </div>

        <div class="grid min-h-[calc(100vh-33px)] lg:grid-cols-[256px_1fr]">
            <aside class="hidden border-r border-slate-800 bg-slate-900 lg:block">
                <nav class="sticky top-0 flex h-[calc(100vh-33px)] flex-col px-3 py-4" aria-label="Navegação da plataforma">
                    <div class="mb-6 flex items-center gap-2.5 px-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-gradient-to-br from-violet-500 to-violet-700 text-sm font-bold text-white shadow-sm">D</span>
                        <span>
                            <span class="block text-[17px] font-semibold leading-5 tracking-tight text-white">Docflow</span>
                            <span class="block text-xs text-slate-400">Plataforma</span>
                        </span>
                    </div>

                    <div class="flex-1">
                        <Link
                            v-for="item in items"
                            :key="item.key"
                            :href="item.href"
                            prefetch
                            :aria-current="activeNav === item.key ? 'page' : undefined"
                            :class="[
                                'focus-ring mb-0.5 flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition',
                                activeNav === item.key ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                            ]"
                        >
                            <Icon :name="item.icon" :size="18" :class="activeNav === item.key ? 'text-white' : 'text-slate-400'" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </div>

                    <div class="mt-auto border-t border-slate-800 pt-3">
                        <Link href="/admin/logout" method="post" as="button" type="button" class="focus-ring flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
                            <Icon name="logout" :size="18" class="text-slate-400" />
                            <span>Sair</span>
                        </Link>
                    </div>
                </nav>
            </aside>

            <div class="min-w-0">
                <header class="sticky top-0 z-30 flex min-h-16 flex-col justify-center gap-1 border-b border-slate-200 bg-white/90 px-4 py-2 backdrop-blur sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                    <div class="min-w-0">
                        <Breadcrumbs v-if="breadcrumbs.length" :items="breadcrumbs" />
                        <h1 class="truncate text-[17px] font-semibold tracking-tight text-slate-900">{{ title }}</h1>
                    </div>
                    <div class="flex items-center gap-2.5 text-sm">
                        <Avatar :name="user.name" />
                        <div class="leading-tight">
                            <p class="font-semibold text-slate-900">{{ user.name }}</p>
                            <p class="text-xs text-slate-500">{{ user.email }}</p>
                        </div>
                    </div>
                </header>

                <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 bg-white px-4 py-2 lg:hidden" aria-label="Navegação da plataforma">
                    <Link
                        v-for="item in items"
                        :key="item.key"
                        :href="item.href"
                        :aria-current="activeNav === item.key ? 'page' : undefined"
                        :class="['focus-ring inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium', activeNav === item.key ? 'bg-violet-50 text-violet-700' : 'text-slate-600 hover:bg-slate-100']"
                    >
                        <Icon :name="item.icon" :size="16" />
                        {{ item.label }}
                    </Link>
                </nav>

                <main class="mx-auto w-full max-w-[1500px] p-4 sm:p-6 lg:p-8">
                    <slot />
                </main>
            </div>
        </div>

        <ToastHost />
        <ConfirmHost />
    </div>
</template>
