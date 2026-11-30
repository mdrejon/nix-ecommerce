<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    items: {
        type: Array,
        default: () => [], // [{ label, href }]
    },
});
</script>

<template>
    <ul v-if="items.length > 0" class="breadcrumb mb-0">
        <li v-for="(item, idx) in items" :key="idx" class="breadcrumb-item" :class="{ active: !item.href }">
            <Link v-if="item.href" :href="item.href">{{ item.label }}</Link>
            <span v-else>{{ item.label }}</span>
        </li>
    </ul>
</template>
