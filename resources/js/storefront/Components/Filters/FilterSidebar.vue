<script setup>
import { ref, watch } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import Rating from '@storefront/Components/Product/Rating.vue';

const props = defineProps({
    facets: {
        type: Object,
        default: () => ({ categories: [], brands: [], attributes: [], price: { min: 0, max: 0 }, ratings: [] }),
    },
    selectedCategories: { type: Array, default: () => [] },
    selectedBrands: { type: Array, default: () => [] },
    selectedAttributeIds: { type: Array, default: () => [] },
    priceRange: { type: String, default: '' },
    selectedRating: { type: [String, Number, null], default: null },
});

const emit = defineEmits([
    'toggle-category',
    'toggle-brand',
    'toggle-attribute',
    'apply-price',
    'select-rating',
    'reset',
]);

const { t } = useTrans();

const minPrice = ref('');
const maxPrice = ref('');

watch(
    () => props.priceRange,
    (val) => {
        if (!val || !val.includes('-')) {
            minPrice.value = '';
            maxPrice.value = '';
            return;
        }
        const [min, max] = val.split('-');
        minPrice.value = min || '';
        maxPrice.value = max || '';
    },
    { immediate: true },
);

function submitPrice() {
    if (!minPrice.value && !maxPrice.value) {
        emit('apply-price', '');
        return;
    }
    emit('apply-price', `${minPrice.value || ''}-${maxPrice.value || ''}`);
}
</script>

<template>
    <div class="tw-space-y-6">
        <div class="tw-flex tw-items-center tw-justify-between">
            <h3 class="tw-text-sm tw-font-bold tw-text-gray-900 tw-uppercase tw-tracking-wider">
                {{ t('Filters') }}
            </h3>
            <button
                type="button"
                class="tw-text-xs tw-font-medium tw-text-red-600 hover:tw-underline"
                @click="emit('reset')"
            >
                {{ t('Clear All') }}
            </button>
        </div>

        <!-- Categories -->
        <div v-if="facets.categories?.length" class="tw-border-t tw-border-gray-200 tw-pt-4">
            <h4 class="tw-text-xs tw-font-bold tw-text-gray-800 tw-mb-3">{{ t('Categories') }}</h4>
            <ul class="tw-space-y-2 tw-max-h-56 tw-overflow-y-auto tw-text-xs">
                <li v-for="cat in facets.categories" :key="cat.id">
                    <label class="tw-flex tw-items-center tw-justify-between tw-gap-2 tw-cursor-pointer tw-text-gray-700 hover:tw-text-gray-950">
                        <span class="tw-flex tw-items-center tw-gap-2">
                            <input
                                type="checkbox"
                                :checked="selectedCategories.includes(cat.slug) || selectedCategories.includes(String(cat.id))"
                                class="tw-rounded tw-border-gray-300 tw-text-[#fcca19]"
                                @change="emit('toggle-category', cat.slug)"
                            />
                            <span>{{ cat.name }}</span>
                        </span>
                        <span class="tw-text-[11px] tw-text-gray-400">({{ cat.count }})</span>
                    </label>
                </li>
            </ul>
        </div>

        <!-- Price Range -->
        <div class="tw-border-t tw-border-gray-200 tw-pt-4">
            <h4 class="tw-text-xs tw-font-bold tw-text-gray-800 tw-mb-3">{{ t('Price Range') }}</h4>
            <form class="tw-flex tw-items-center tw-gap-2" @submit.prevent="submitPrice">
                <input
                    v-model="minPrice"
                    type="number"
                    min="0"
                    :placeholder="facets.price?.min ? String(Math.floor(facets.price.min)) : t('Min')"
                    class="tw-w-full tw-h-8 tw-px-2 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <span class="tw-text-gray-400">-</span>
                <input
                    v-model="maxPrice"
                    type="number"
                    min="0"
                    :placeholder="facets.price?.max ? String(Math.ceil(facets.price.max)) : t('Max')"
                    class="tw-w-full tw-h-8 tw-px-2 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <button
                    type="submit"
                    class="tw-h-8 tw-px-3 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold tw-shrink-0"
                >
                    {{ t('Go') }}
                </button>
            </form>
        </div>

        <!-- Brands -->
        <div v-if="facets.brands?.length" class="tw-border-t tw-border-gray-200 tw-pt-4">
            <h4 class="tw-text-xs tw-font-bold tw-text-gray-800 tw-mb-3">{{ t('Brands') }}</h4>
            <ul class="tw-space-y-2 tw-max-h-52 tw-overflow-y-auto tw-text-xs">
                <li v-for="brand in facets.brands" :key="brand.id">
                    <label class="tw-flex tw-items-center tw-justify-between tw-gap-2 tw-cursor-pointer tw-text-gray-700 hover:tw-text-gray-950">
                        <span class="tw-flex tw-items-center tw-gap-2">
                            <input
                                type="checkbox"
                                :checked="selectedBrands.includes(brand.slug) || selectedBrands.includes(String(brand.id))"
                                class="tw-rounded tw-border-gray-300"
                                @change="emit('toggle-brand', brand.slug)"
                            />
                            <span>{{ brand.name }}</span>
                        </span>
                        <span class="tw-text-[11px] tw-text-gray-400">({{ brand.count }})</span>
                    </label>
                </li>
            </ul>
        </div>

        <!-- Attributes -->
        <div
            v-for="attr in facets.attributes || []"
            :key="attr.id"
            class="tw-border-t tw-border-gray-200 tw-pt-4"
        >
            <h4 class="tw-text-xs tw-font-bold tw-text-gray-800 tw-mb-3">{{ attr.name }}</h4>
            <div class="tw-flex tw-flex-wrap tw-gap-2">
                <button
                    v-for="val in attr.values"
                    :key="val.id"
                    type="button"
                    class="tw-inline-flex tw-items-center tw-gap-1.5 tw-px-2.5 tw-py-1 tw-rounded tw-text-xs tw-border tw-transition"
                    :class="
                        selectedAttributeIds.includes(String(val.id)) || selectedAttributeIds.includes(val.slug)
                            ? 'primary-bg-color tw-bg-[#fcca19]/25 tw-border-[#fcca19] tw-font-bold tw-text-gray-950'
                            : 'tw-border-gray-300 tw-bg-white tw-text-gray-700 hover:tw-border-gray-500'
                    "
                    @click="emit('toggle-attribute', String(val.id))"
                >
                    <span
                        v-if="val.color_code"
                        class="tw-w-3 tw-h-3 tw-rounded-full tw-border tw-border-black/15"
                        :style="{ backgroundColor: val.color_code }"
                    />
                    <span>{{ val.value }}</span>
                    <span class="tw-text-[10px] tw-text-gray-400">({{ val.count }})</span>
                </button>
            </div>
        </div>

        <!-- Ratings -->
        <div v-if="facets.ratings?.length" class="tw-border-t tw-border-gray-200 tw-pt-4">
            <h4 class="tw-text-xs tw-font-bold tw-text-gray-800 tw-mb-3">{{ t('Customer Rating') }}</h4>
            <ul class="tw-space-y-1.5 tw-text-xs">
                <li v-for="r in facets.ratings" :key="r.stars">
                    <button
                        type="button"
                        class="tw-w-full tw-flex tw-items-center tw-justify-between tw-py-1 tw-px-1.5 tw-rounded hover:tw-bg-gray-100"
                        :class="{ 'tw-bg-[#fcca19]/20 tw-font-semibold': Number(selectedRating) === r.stars }"
                        @click="emit('select-rating', Number(selectedRating) === r.stars ? null : r.stars)"
                    >
                        <Rating :rating="r.stars" :show-count="false" />
                        <span class="tw-text-[11px] tw-text-gray-500">&amp; up ({{ r.count }})</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
