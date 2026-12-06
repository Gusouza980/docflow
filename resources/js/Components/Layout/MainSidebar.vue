<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppSidebar from './AppSidebar.vue';

defineProps({
    active: { type: String, default: null },
});

const page = usePage();
const permissions = computed(() => page.props.auth?.permissions ?? {});

const groups = computed(() => [
    {
        key: 'operation',
        label: 'Operação',
        items: [
            { key: 'my-day', label: 'Meu dia', icon: 'sun', href: '/plataforma/my-day' },
            { key: 'clients', label: 'Clientes', icon: 'users', href: '/plataforma/clients' },
            { key: 'tasks', label: 'Tarefas', icon: 'tasks', href: '/plataforma/tasks' },
            { key: 'deadlines', label: 'Prazos', icon: 'clock', href: '/plataforma/deadlines' },
            { key: 'calendar', label: 'Agenda', icon: 'calendar', href: '/plataforma/calendar' },
            { key: 'documents', label: 'Documentos', icon: 'folder', href: '/plataforma/documents' },
            { key: 'document-requests', label: 'Solicitações', icon: 'inbox', href: '/plataforma/document-requests' },
        ],
    },
    {
        key: 'commercial',
        label: 'Comercial',
        items: [
            ...(permissions.value.can_access_crm ? [
                { key: 'leads', label: 'CRM', icon: 'briefcase', href: '/plataforma/leads' },
            ] : []),
            ...(permissions.value.can_manage_organization ? [
                { key: 'service-types', label: 'Serviços', icon: 'layers', href: '/plataforma/service-types' },
            ] : []),
            { key: 'contracts', label: 'Contratos', icon: 'file-text', href: '/plataforma/contracts' },
        ],
    },
    {
        key: 'communication',
        label: 'Comunicação',
        items: [
            { key: 'portal', label: 'Portal', icon: 'link', href: '/plataforma/portal' },
            { key: 'message-batch', label: 'Envio em lote', icon: 'send', href: '/plataforma/messages/batch' },
            { key: 'message-templates', label: 'Modelos', icon: 'mail', href: '/plataforma/message-templates' },
        ],
    },
    {
        key: 'management',
        label: 'Gestão',
        items: [
            { key: 'dashboard', label: 'Dashboard', icon: 'chart', href: '/plataforma/dashboard' },
            ...(permissions.value.can_access_finance ? [
                { key: 'finance', label: 'Financeiro', icon: 'dollar', href: '/plataforma/finance' },
            ] : []),
            { key: 'reports', label: 'Relatórios', icon: 'receipt', href: '/plataforma/reports' },
        ],
    },
    {
        key: 'settings',
        label: 'Configuração',
        items: [
            { key: 'organizations', label: 'Organizações', icon: 'building', href: '/plataforma/organizations' },
            { key: 'team', label: 'Equipe', icon: 'user', href: '/plataforma/team' },
            { key: 'task-templates', label: 'Modelos de tarefa', icon: 'copy', href: '/plataforma/task-templates' },
            ...(permissions.value.can_access_crm && permissions.value.can_manage_organization ? [
                { key: 'onboarding-templates', label: 'Onboarding', icon: 'sparkles', href: '/plataforma/onboarding-templates' },
            ] : []),
            ...(permissions.value.can_access_automations ? [
                { key: 'automations', label: 'Automações', icon: 'zap', href: '/plataforma/automations' },
            ] : []),
            { key: 'announcements', label: 'Comunicados', icon: 'bell', href: '/plataforma/announcements' },
            { key: 'security', label: 'Segurança', icon: 'lock', href: '/plataforma/security' },
            ...(permissions.value.can_access_audit ? [
                { key: 'audit', label: 'Auditoria', icon: 'shield', href: '/plataforma/audit' },
            ] : []),
        ],
    },
]);
</script>

<template>
    <AppSidebar :groups="groups" :active="active" />
</template>
