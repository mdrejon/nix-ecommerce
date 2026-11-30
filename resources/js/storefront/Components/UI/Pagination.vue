<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    paginator: {
        type: Object,
        default: () => ({}),
    },
});

const links = computed(() => {
    if (Array.isArray(props.paginator?.meta?.links)) {
        return props.paginator.meta.links;
    }
    if (Array.isArray(props.paginator?.links)) {
        return props.paginator.links;
    }
    return [];
});

const hasMultiplePages = computed(() => {
    const meta = props.paginator?.meta || props.paginator;
    return Number(meta?.last_page ?? 1) > 1;
});
</script>

<template>
    <nav v-if="hasMultiplePages && links.length" :aria-label="$t('Pagination')" class="tw-flex tw-justify-center tw-mt-8">
        <ul class="tw-inline-flex tw-items-center tw-gap-1.5 tw-flex-wrap">
            <li v-for="(link, index) in links" :key="index">
                <span
                    v-if="!link.url"
                    class="tw-px-3 tw-py-1.5 tw-text-xs tw-rounded tw-border tw-border-gray-200 tw-text-gray-400 tw-cursor-not-allowed"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="tw-px-3 tw-py-1.5 tw-text-xs tw-rounded tw-border tw-transition-colors"
                    :class="
                        link.active
                            ? 'primary-bg-color tw-bg-[#fcca19] tw-border-[#fcca19] tw-text-gray-950 tw-font-bold'
                            : 'tw-border-gray-200 tw-bg-white tw-text-gray-700 hover:tw-border-gray-400'
                    "
                    v-html="link.label"
                />
            </li>
        </ul>
    </nav>
</template>
