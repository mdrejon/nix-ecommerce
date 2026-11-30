<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <nav v-if="items.length" :aria-label="$t('Breadcrumb')" class="tw-py-3 tw-text-xs tw-text-gray-500">
        <ol class="tw-flex tw-flex-wrap tw-items-center tw-gap-1.5">
            <li v-for="(item, idx) in items" :key="idx" class="tw-inline-flex tw-items-center tw-gap-1.5">
                <i v-if="idx > 0" class="fas fa-chevron-right tw-text-[9px] tw-text-gray-400 rtl:tw-rotate-180" />
                <Link
                    v-if="item.url && idx < items.length - 1"
                    :href="item.url"
                    class="hover:tw-text-gray-900 tw-transition-colors"
                >
                    {{ item.label }}
                </Link>
                <span v-else class="tw-font-medium tw-text-gray-800 tw-line-clamp-1">
                    {{ item.label }}
                </span>
            </li>
        </ol>
    </nav>
</template>
