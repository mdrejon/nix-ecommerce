<script setup>
import { computed } from 'vue';

const props = defineProps({
    value: {
        type: [String, Number, Boolean],
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    color: {
        type: String,
        default: '',
    },
});

const COLOR_MAP = {
    active: 'success',
    published: 'success',
    approved: 'success',
    paid: 'success',
    completed: 'success',
    delivered: 'success',
    verified: 'success',
    pending: 'warning',
    pending_review: 'warning',
    grace_period: 'warning',
    processing: 'info',
    in_transit: 'info',
    inactive: 'secondary',
    draft: 'secondary',
    rejected: 'danger',
    cancelled: 'danger',
    failed: 'danger',
    expired: 'danger',
    banned: 'danger',
};

const resolvedColor = computed(() => {
    if (props.color) {
        return props.color;
    }
    const normalized = String(props.value ?? '').toLowerCase();
    return COLOR_MAP[normalized] ?? 'secondary';
});

const badgeClass = computed(() => {
    const c = resolvedColor.value;
    if (c === 'success') {
        return 'badge-mv-success f-12 f-w-600';
    }
    if (c === 'warning') {
        return 'bg-warning text-dark f-12 f-w-600';
    }
    return `bg-${c} f-12 f-w-600`;
});

const displayLabel = computed(() => props.label || String(props.value ?? '—'));
</script>

<template>
    <span class="badge" :class="badgeClass">{{ displayLabel }}</span>
</template>
