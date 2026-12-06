<script setup>
/* Renders the dialog behind useConfirm(). Mounted once in AppLayout. */
import Modal from './Modal.vue';
import Button from '../UI/Button.vue';
import { useConfirm } from '../../composables/useConfirm';

const { state, settle } = useConfirm();
</script>

<template>
    <Modal persistent v-if="state.open" open size="sm" :title="state.title" :icon="state.tone === 'danger' ? 'alert' : 'info'" hide-close @close="settle(false)">
        <p v-if="state.message" class="text-sm leading-6 text-slate-600">{{ state.message }}</p>
        <template #footer>
            <Button variant="secondary" @click="settle(false)">{{ state.cancelLabel }}</Button>
            <Button :variant="state.tone === 'danger' ? 'danger' : 'primary'" data-autofocus @click="settle(true)">{{ state.confirmLabel }}</Button>
        </template>
    </Modal>
</template>
