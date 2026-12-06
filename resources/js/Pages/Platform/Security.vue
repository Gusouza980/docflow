<script setup>
import { Head } from '@inertiajs/vue3';
import PlatformLayout from '../../Layouts/PlatformLayout.vue';
import TwoFactorPanel from '../../Components/Security/TwoFactorPanel.vue';

defineProps({
    twoFactor: { type: Object, required: true },
});
</script>

<template>
    <Head title="Segurança da conta" />
    <PlatformLayout title="Segurança da conta" active-nav="security" :breadcrumbs="[{ label: 'Segurança' }]">
        <div class="mx-auto max-w-3xl">
            <TwoFactorPanel :two-factor="twoFactor" />
        </div>
    </PlatformLayout>
</template>
