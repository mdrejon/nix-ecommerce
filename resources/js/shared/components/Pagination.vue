<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    meta: {
        type: Object,
        default: null,
    },
    links: {
        type: Array,
        default: null,
    },
    variant: {
        type: String,
        default: 'bootstrap', // 'bootstrap' | 'storefront'
    },
    preserveScroll: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['navigate']);
const { t } = useTrans();

const pageLinks = computed(() => props.links ?? props.meta?.links ?? []);

function cleanLabel(label) {
    return String(label ?? '')
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/<[^>]+>/g, '');
}
</script>

<template>
    <nav v-if="pageLinks.length > 3" :aria-label="t('Pagination')">
        <ul v-if="variant === 'bootstrap'" class="pagination mb-0">
            <li
                v-for="(link, index) in pageLinks"
                :key="index"
                class="page-item"
                :class="{ active: link.active, disabled: !link.url }"
            >
                <Link
                    v-if="link.url"
                    class="page-link"
                    :href="link.url"
                    :preserve-scroll="preserveScroll"
                    preserve-state
                    @click="emit('navigate', link.url)"
                >
                    {{ cleanLabel(link.label) }}
                </Link>
                <span v-else class="page-link">{{ cleanLabel(link.label) }}</span>
            </li>
        </ul>

        <ul v-else class="tw-flex tw-flex-wrap tw-items-center tw-gap-1.5 tw-list-none tw-p-0 tw-m-0">
            <li v-for="(link, index) in pageLinks" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    :preserve-scroll="preserveScroll"
                    preserve-state
                    class="tw-inline-flex tw-items-center tw-justify-center tw-min-w-[36px] tw-h-9 tw-px-3 tw-rounded tw-text-sm tw-font-medium tw-border tw-transition-colors"
                    :class="link.active
                        ? 'tw-bg-[#fcca19] tw-border-[#fcca19] tw-text-[#2c2c2c]'
                        : 'tw-bg-white tw-border-gray-300 tw-text-gray-700 hover:tw-bg-gray-100'"
                    @click="emit('navigate', link.url)"
                >
                    {{ cleanLabel(link.label) }}
                </Link>
                <span
                    v-else
                    class="tw-inline-flex tw-items-center tw-justify-center tw-min-w-[36px] tw-h-9 tw-px-3 tw-rounded tw-text-sm tw-border tw-border-gray-200 tw-text-gray-400 tw-bg-gray-50"
                >
                    {{ cleanLabel(link.label) }}
                </span>
            </li>
        </ul>
    </nav>
</template>
