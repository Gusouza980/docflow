<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import TwoFactorPanel from '../../Components/Security/TwoFactorPanel.vue';

defineProps({
    twoFactor: { type: Object, required: true },
});
</script>

<template>
    <Head title="Segurança da conta" />
    <AppLayout title="Segurança da conta" active-nav="security" :breadcrumbs="[{ label: 'Segurança' }]">
        <div class="mx-auto max-w-3xl">
            <TwoFactorPanel :two-factor="twoFactor" />
        </div>
    </AppLayout>
</template>
