<script setup>
import { formatDateTime } from '@shared/utils/format';

defineProps({
    items: {
        type: Array,
        default: () => [], // [{ title, subtitle, timestamp, color, note }]
    },
});
</script>

<template>
    <ul class="list-unstyled mb-0 nix-timeline">
        <li
            v-for="(item, index) in items"
            :key="index"
            class="position-relative pb-3 ps-4 border-start border-2"
        >
            <span
                class="position-absolute rounded-circle"
                :class="`bg-${item.color || 'primary'}`"
                style="width: 11px; height: 11px; left: -6px; top: 4px;"
            />
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <strong class="small">{{ item.title }}</strong>
                <small v-if="item.timestamp" class="text-muted">{{ formatDateTime(item.timestamp) }}</small>
            </div>
            <div v-if="item.subtitle" class="small text-muted">{{ item.subtitle }}</div>
            <p v-if="item.note" class="small mb-0 mt-1 text-secondary">{{ item.note }}</p>
        </li>
    </ul>
</template>
