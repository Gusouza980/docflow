<script setup>
defineProps({
    title: { type: String, default: 'Acesse sua conta' },
    subtitle: { type: String, default: 'Entre para organizar clientes, documentos, prazos e finanças.' },
});
</script>

<template>
    <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-slate-50 px-4 py-10">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-80 bg-gradient-to-b from-blue-100/70 to-transparent" aria-hidden="true" />
        <section class="relative w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-lg">
            <div class="mb-6">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 text-base font-bold text-white shadow-sm shadow-blue-900/25">D</span>
                    <span class="text-lg font-semibold tracking-tight text-slate-900">Docflow</span>
                </div>
                <h1 class="mt-6 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
                <p class="mt-1.5 text-sm leading-6 text-slate-500">{{ subtitle }}</p>
            </div>
            <slot />
        </section>
    </main>
</template>
