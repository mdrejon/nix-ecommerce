<script setup>
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    icon: {
        type: String,
        default: 'fas fa-inbox',
    },
    title: {
        type: String,
        default: '',
    },
    description: {
        type: String,
        default: '',
    },
});

const { t } = useTrans();
</script>

<template>
    <div class="nix-empty-state text-center py-5 px-3">
        <div class="mb-3" style="font-size: 2.5rem; opacity: 0.45;">
            <i :class="icon" aria-hidden="true" />
        </div>
        <h5 class="mb-1">{{ title || t('No records found') }}</h5>
        <p v-if="description" class="text-muted mb-3">{{ description }}</p>
        <slot name="action" />
    </div>
</template>
