<script setup>
/* Two-factor enrolment: start → scan/enter the key → confirm with a code → keep the recovery codes. */
import { useForm } from '@inertiajs/vue3';
import Alert from '../Feedback/Alert.vue';
import Badge from '../UI/Badge.vue';
import Button from '../UI/Button.vue';
import Card from '../UI/Card.vue';
import TextInput from '../Forms/TextInput.vue';
import { useConfirm } from '../../composables/useConfirm';

const props = defineProps({
    twoFactor: { type: Object, required: true },
});

const { confirm } = useConfirm();
const startForm = useForm({});
const confirmForm = useForm({ code: '' });
const disableForm = useForm({ password: '' });

const start = () => startForm.post(`${props.twoFactor.base}/start`, { preserveScroll: true });
const confirmCode = () => confirmForm.post(`${props.twoFactor.base}/confirm`, { preserveScroll: true, onSuccess: () => confirmForm.reset() });

async function disable() {
    if (!(await confirm({ title: 'Desativar a verificação em duas etapas?', message: 'Sua conta volta a depender só da senha.', confirmLabel: 'Desativar', tone: 'danger' }))) {
        return;
    }

    disableForm.delete(props.twoFactor.base, { preserveScroll: true, onFinish: () => disableForm.reset() });
}
</script>

<template>
    <Card title="Verificação em duas etapas" subtitle="Além da senha, pedimos um código do seu celular a cada login. Protege sua conta mesmo se a senha vazar.">
        <template #actions>
            <Badge :tone="twoFactor.enabled ? 'success' : 'warning'" dot>{{ twoFactor.enabled ? 'Ativada' : 'Desativada' }}</Badge>
        </template>

        <Alert v-if="twoFactor.required && !twoFactor.enabled" tone="warning" class="mb-4">Esta área exige a verificação em duas etapas. Ative para continuar.</Alert>

        <div v-if="twoFactor.recovery_codes" class="mb-5">
            <Alert tone="success" title="Guarde estes códigos de recuperação">
                Cada um funciona uma única vez, caso você perca o celular. Eles não serão exibidos de novo.
            </Alert>
            <ul class="mt-3 grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-4 font-mono text-sm text-slate-800 sm:grid-cols-4">
                <li v-for="code in twoFactor.recovery_codes" :key="code">{{ code }}</li>
            </ul>
        </div>

        <template v-if="!twoFactor.enabled && !twoFactor.pending">
            <p class="mb-4 text-sm text-slate-600">Você vai precisar de um aplicativo autenticador (Google Authenticator, Authy, 1Password…).</p>
            <Button icon="shield" :loading="startForm.processing" @click="start">Ativar verificação em duas etapas</Button>
        </template>

        <form v-else-if="twoFactor.pending" class="grid max-w-md gap-4" @submit.prevent="confirmCode">
            <ol class="grid gap-3 text-sm text-slate-700">
                <li><strong>1.</strong> No aplicativo, adicione uma conta e escolha “inserir chave manualmente”.</li>
                <li>
                    <strong>2.</strong> Informe esta chave:
                    <code class="mt-1 block break-all rounded-lg bg-slate-100 px-3 py-2 font-mono text-sm tracking-wider text-slate-900">{{ twoFactor.secret }}</code>
                    <a :href="twoFactor.uri" class="mt-1 inline-block text-xs font-semibold text-blue-700 hover:underline">Abrir direto no aplicativo (celular)</a>
                </li>
                <li><strong>3.</strong> Digite o código de 6 dígitos que o aplicativo mostrar:</li>
            </ol>
            <TextInput id="two-factor-code" v-model="confirmForm.code" label="Código" placeholder="000000" autocomplete="one-time-code" required :error="confirmForm.errors.code" />
            <div class="flex gap-2">
                <Button type="submit" :loading="confirmForm.processing">Confirmar e ativar</Button>
                <Button variant="ghost" :loading="startForm.processing" @click="start">Gerar outra chave</Button>
            </div>
        </form>

        <div v-else class="grid max-w-md gap-4">
            <p class="text-sm text-slate-600">Códigos de recuperação restantes: <strong class="tabular-nums">{{ twoFactor.remaining_recovery_codes }}</strong></p>
            <form v-if="!twoFactor.required" class="grid gap-3" @submit.prevent="disable">
                <TextInput id="two-factor-password" v-model="disableForm.password" type="password" label="Confirme sua senha para desativar" required :error="disableForm.errors.password" />
                <div><Button type="submit" variant="danger-soft" :loading="disableForm.processing">Desativar</Button></div>
            </form>
        </div>
    </Card>
</template>
