<script setup>
defineProps({
    size: {
        type: String,
        default: '', // 'sm' | ''
    },
    label: {
        type: String,
        default: 'Loading...',
    },
});
</script>

<template>
    <span
        class="spinner-border"
        :class="size === 'sm' ? 'spinner-border-sm' : ''"
        role="status"
    >
        <span class="visually-hidden">{{ label }}</span>
    </span>
</template>
