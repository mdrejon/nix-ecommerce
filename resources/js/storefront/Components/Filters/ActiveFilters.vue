<script setup>
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    attributeTokens: { type: Array, default: () => [] },
});

const emit = defineEmits(['remove', 'clear-all']);
const { t } = useTrans();

const chips = computed(() => {
    const list = [];
    if (props.filters.keyword) {
        list.push({ key: 'keyword', value: null, label: `${t('Search')}: "${props.filters.keyword}"` });
    }
    props.categories.forEach((cat) => {
        list.push({ key: 'categories', value: cat, label: `${t('Category')}: ${cat}` });
    });
    props.brands.forEach((brand) => {
        list.push({ key: 'brands', value: brand, label: `${t('Brand')}: ${brand}` });
    });
    if (props.attributeTokens.length) {
        list.push({ key: 'attributes', value: null, label: `${t('Attributes')} (${props.attributeTokens.length})` });
    }
    if (props.filters.price_range) {
        list.push({ key: 'price_range', value: null, label: `${t('Price')}: ${props.filters.price_range}` });
    }
    if (props.filters.rating) {
        list.push({ key: 'rating', value: null, label: `${props.filters.rating}+ ${t('Stars')}` });
    }
    if (props.filters.vendor) {
        list.push({ key: 'vendor', value: null, label: `${t('Store')}: ${props.filters.vendor}` });
    }
    return list;
});
</script>

<template>
    <div v-if="chips.length" class="tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-mb-4">
        <span
            v-for="(chip, idx) in chips"
            :key="`${chip.key}-${chip.value || idx}`"
            class="tw-inline-flex tw-items-center tw-gap-1.5 tw-px-2.5 tw-py-1 tw-rounded-full tw-bg-gray-100 tw-text-xs tw-text-gray-800"
        >
            <span>{{ chip.label }}</span>
            <button
                type="button"
                class="tw-text-gray-500 hover:tw-text-red-600"
                aria-label="Remove filter"
                @click="emit('remove', chip)"
            >
                <i class="fas fa-times tw-text-[10px]" />
            </button>
        </span>

        <button
            type="button"
            class="tw-text-xs tw-font-semibold tw-text-red-600 hover:tw-underline tw-ms-1"
            @click="emit('clear-all')"
        >
            {{ t('Clear All') }}
        </button>
    </div>
</template>
