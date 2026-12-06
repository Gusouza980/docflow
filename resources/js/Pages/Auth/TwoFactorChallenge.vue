<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Button from '../../Components/UI/Button.vue';
import TextInput from '../../Components/Forms/TextInput.vue';

const props = defineProps({
    action: { type: String, required: true },
});

const form = useForm({ code: '' });

function submit() {
    form.post(props.action, { onFinish: () => form.reset('code') });
}
</script>

<template>
    <Head title="Verificação em duas etapas" />
    <AuthLayout title="Verificação em duas etapas" subtitle="Digite o código de 6 dígitos do aplicativo autenticador. Sem o celular, use um código de recuperação.">
        <form class="grid gap-4" @submit.prevent="submit">
            <TextInput id="code" v-model="form.code" label="Código" icon="shield" autocomplete="one-time-code" placeholder="000000" required :error="form.errors.code" />
            <Button type="submit" block :loading="form.processing">Verificar e entrar</Button>
        </form>
    </AuthLayout>
</template>
