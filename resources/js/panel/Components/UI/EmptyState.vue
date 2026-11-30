<script setup>
import EmptyState from '@shared/components/EmptyState.vue';

defineProps({
    icon: { type: String, default: 'fas fa-inbox' },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
</script>

<template>
    <EmptyState :icon="icon" :title="title" :description="description">
        <template v-if="$slots.action" #action>
            <slot name="action" />
        </template>
    </EmptyState>
</template>
