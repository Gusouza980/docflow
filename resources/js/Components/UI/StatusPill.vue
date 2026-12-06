<script setup>
import { useLabels } from '../../composables/useLabels';

defineProps({
    status: { type: String, required: true },
    /** Optional override. Without it the label comes from the server registry (App\\Support\\Labels). */
    label: { type: String, default: null },
});

const { label: lookup } = useLabels();

const tones = {
    pending: 'bg-amber-50 text-amber-700 ring-amber-200',
    open: 'bg-amber-50 text-amber-700 ring-amber-200',
    partial: 'bg-blue-50 text-blue-700 ring-blue-200',
    paid: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    requested: 'bg-amber-50 text-amber-700 ring-amber-200',
    received: 'bg-blue-50 text-blue-700 ring-blue-200',
    under_review: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    in_progress: 'bg-blue-50 text-blue-700 ring-blue-200',
    blocked: 'bg-red-50 text-red-700 ring-red-200',
    approved: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    completed: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    rejected: 'bg-red-50 text-red-700 ring-red-200',
    expired: 'bg-rose-50 text-rose-700 ring-rose-200',
    replaced: 'bg-slate-100 text-slate-600 ring-slate-200',
    review_requested: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    review_approved: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    adjustment_requested: 'bg-amber-50 text-amber-700 ring-amber-200',
    scheduled: 'bg-blue-50 text-blue-700 ring-blue-200',
    confirmed: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    done: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    overdue: 'bg-rose-50 text-rose-700 ring-rose-200',
    cancelled: 'bg-slate-100 text-slate-600 ring-slate-200',
    renegotiated: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    critical: 'bg-red-50 text-red-800 ring-red-200',
    active: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    sent: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    queued: 'bg-amber-50 text-amber-700 ring-amber-200',
    failed: 'bg-red-50 text-red-700 ring-red-200',
    registered: 'bg-slate-100 text-slate-700 ring-slate-200',
    granted: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    revoked: 'bg-red-50 text-red-700 ring-red-200',
    new: 'bg-blue-50 text-blue-700 ring-blue-200',
    triage: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    waiting_client: 'bg-amber-50 text-amber-700 ring-amber-200',
    waiting_third_party: 'bg-amber-50 text-amber-700 ring-amber-200',
    resolved: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    suspended: 'bg-red-50 text-red-700 ring-red-200',
    accepted: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    inactive: 'bg-slate-100 text-slate-600 ring-slate-200',
    negotiation: 'bg-blue-50 text-blue-700 ring-blue-200',
    delinquent: 'bg-amber-50 text-amber-700 ring-amber-200',
    closed: 'bg-slate-100 text-slate-600 ring-slate-200',
    draft: 'bg-slate-100 text-slate-600 ring-slate-200',
    reviewed: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    released: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    succeeded: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    past_due: 'bg-rose-50 text-rose-700 ring-rose-200',
    trialing: 'bg-blue-50 text-blue-700 ring-blue-200',
    void: 'bg-slate-100 text-slate-600 ring-slate-200',
    canceled: 'bg-slate-100 text-slate-600 ring-slate-200',
    won: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    lost: 'bg-red-50 text-red-700 ring-red-200',
    expiring: 'bg-amber-50 text-amber-700 ring-amber-200',
};
const fallbackTone = 'bg-slate-100 text-slate-700 ring-slate-200';
</script>

<template>
    <span
        :class="[
            'inline-flex h-6 items-center whitespace-nowrap rounded-full px-2.5 text-xs font-medium ring-1 ring-inset',
            tones[status] ?? fallbackTone,
        ]"
    >
        {{ label ?? lookup('status', status) }}
    </span>
</template>
