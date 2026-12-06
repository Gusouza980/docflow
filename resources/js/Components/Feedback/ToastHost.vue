<script setup>
/* Renders the queue behind useToast(). Mounted once in AppLayout. */
import Toast from './Toast.vue';
import { useToast } from '../../composables/useToast';

const { toasts, dismiss } = useToast();
</script>

<template>
    <Teleport to="body">
        <div class="pointer-events-none fixed inset-x-0 bottom-20 z-[80] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:bottom-6 sm:right-6 sm:items-end lg:bottom-6" aria-live="polite">
            <Toast v-for="toast in toasts" :key="toast.id" :tone="toast.tone" :title="toast.title" :message="toast.message" @dismiss="dismiss(toast.id)" />
        </div>
    </Teleport>
</template>
