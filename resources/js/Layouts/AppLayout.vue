<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useFlashToasts } from '../composables/useFlashToasts';
import AppTopbar from '../Components/Layout/AppTopbar.vue';
import ConfirmHost from '../Components/Overlays/ConfirmHost.vue';
import Drawer from '../Components/Overlays/Drawer.vue';
import Icon from '../Components/Icons/Icon.vue';
import ImpersonationBanner from '../Components/Layout/ImpersonationBanner.vue';
import MainSidebar from '../Components/Layout/MainSidebar.vue';
import PlanUsageBanner from '../Components/Layout/PlanUsageBanner.vue';
import SubscriptionBanner from '../Components/Layout/SubscriptionBanner.vue';
import ToastHost from '../Components/Feedback/ToastHost.vue';

defineProps({
    title: { type: String, default: 'Docflow' },
    breadcrumbs: { type: Array, default: () => [] },
    activeNav: { type: String, default: null },
});

const page = usePage();
const menuOpen = ref(false);

useFlashToasts();

const organizationName = computed(() => page.props.auth?.membership?.organization?.name ?? 'Sem organização');
const user = computed(() => page.props.auth?.user ?? { name: 'Usuário', email: '' });
const mobileNav = computed(() => [
    { key: 'my-day', label: 'Meu dia', icon: 'sun', href: '/plataforma/my-day' },
    { key: 'clients', label: 'Clientes', icon: 'users', href: '/plataforma/clients' },
    { key: 'tasks', label: 'Tarefas', icon: 'tasks', href: '/plataforma/tasks' },
    ...(page.props.auth?.permissions?.can_access_finance ? [
        { key: 'finance', label: 'Financeiro', icon: 'dollar', href: '/plataforma/finance' },
    ] : []),
]);
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <ImpersonationBanner />
        <div class="grid min-h-screen lg:grid-cols-[256px_1fr]">
            <aside class="hidden lg:block">
                <MainSidebar :active="activeNav" />
            </aside>
            <div class="min-w-0">
                <AppTopbar :title="title" :breadcrumbs="breadcrumbs" :organization="organizationName" :user="user" @menu="menuOpen = true" />
                <main class="mx-auto w-full max-w-[1500px] p-4 pb-24 sm:p-6 sm:pb-24 lg:p-8 lg:pb-8">
                    <div class="grid gap-4">
                        <SubscriptionBanner />
                        <PlanUsageBanner />
                    </div>
                    <slot />
                </main>
                <footer class="border-t border-slate-200 px-4 py-4 pb-24 text-xs text-slate-400 sm:px-6 lg:px-8 lg:pb-4">
                    Docflow · Plataforma de gestão para escritórios
                </footer>
            </div>
        </div>

        <nav class="fixed inset-x-0 bottom-0 z-20 grid border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" :class="mobileNav.length === 4 ? 'grid-cols-4' : 'grid-cols-3'" aria-label="Navegação rápida">
            <Link
                v-for="item in mobileNav"
                :key="item.key"
                :href="item.href"
                :class="['focus-ring flex min-h-14 flex-col items-center justify-center gap-0.5 px-2 text-[11px] font-medium', activeNav === item.key ? 'text-blue-700' : 'text-slate-500']"
                :aria-current="activeNav === item.key ? 'page' : undefined"
            >
                <Icon :name="item.icon" :size="20" />
                {{ item.label }}
            </Link>
        </nav>

        <Drawer v-if="menuOpen" open side="left" size="sm" title="Menu" @close="menuOpen = false">
            <div @click.capture="(event) => event.target.closest('a') && (menuOpen = false)">
                <MainSidebar :active="activeNav" class="static! h-auto! border-0! p-0!" />
            </div>
        </Drawer>

        <ToastHost />
        <ConfirmHost />
    </div>
</template>
