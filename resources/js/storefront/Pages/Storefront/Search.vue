<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Drawer from '@storefront/Components/UI/Drawer.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import ProductCard from '@storefront/Components/Product/ProductCard.vue';
import FilterSidebar from '@storefront/Components/Filters/FilterSidebar.vue';
import ActiveFilters from '@storefront/Components/Filters/ActiveFilters.vue';
import SortBar from '@storefront/Components/Filters/SortBar.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';
import Skeleton from '@storefront/Components/UI/Skeleton.vue';
import { usePageLoading } from '@shared/composables/usePageLoading';

const { loading: pageLoading } = usePageLoading();

const props = defineProps({
    products: { type: Object, required: true },
    facets: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const mobileFiltersOpen = ref(false);
const viewMode = ref('grid');

function parseTokens(raw) {
    if (Array.isArray(raw)) {
        return raw.map(String).filter(Boolean);
    }
    if (typeof raw === 'string') {
        return raw.split(',').map((s) => s.trim()).filter(Boolean);
    }
    return [];
}

const selectedCategories = computed(() => parseTokens(props.filters.categories));
const selectedBrands = computed(() => parseTokens(props.filters.brands));
const selectedAttributes = computed(() => parseTokens(props.filters.attributes));

const items = computed(() => props.products?.data || []);
const total = computed(() => Number(props.products?.meta?.total ?? items.value.length));

function applyFilters(patch) {
    const merged = {
        keyword: props.filters.keyword || undefined,
        categories: props.filters.categories || undefined,
        brands: props.filters.brands || undefined,
        attributes: props.filters.attributes || undefined,
        price_range: props.filters.price_range || undefined,
        rating: props.filters.rating || undefined,
        vendor: props.filters.vendor || undefined,
        sort_by: props.filters.sort_by && props.filters.sort_by !== 'latest' ? props.filters.sort_by : undefined,
        per_page: props.filters.per_page && Number(props.filters.per_page) !== 20 ? props.filters.per_page : undefined,
        ...patch,
    };

    const clean = {};
    Object.entries(merged).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') {
            clean[k] = v;
        }
    });

    router.get(route('search.products'), clean, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function toggleListToken(list, token, key) {
    const next = list.includes(token) ? list.filter((tItem) => tItem !== token) : [...list, token];
    applyFilters({ [key]: next.length ? next.join(',') : undefined });
}

function handleRemoveChip(chip) {
    if (chip.key === 'categories' && chip.value) {
        toggleListToken(selectedCategories.value, chip.value, 'categories');
    } else if (chip.key === 'brands' && chip.value) {
        toggleListToken(selectedBrands.value, chip.value, 'brands');
    } else {
        applyFilters({ [chip.key]: undefined });
    }
}

function resetAll() {
    router.get(route('search.products'), {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <SeoHead
        :title="filters.keyword ? `${t('Search')}: ${filters.keyword}` : t('Shop Products')"
        :description="t('Browse and filter products from all our sellers.')"
        :noindex="Boolean(filters.keyword)"
    />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Products') }]" />

        <div class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-6 tw-mt-2">
            <!-- Desktop Sidebar -->
            <aside class="tw-hidden lg:tw-block lg:tw-col-span-3">
                <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-sticky tw-top-28">
                    <FilterSidebar
                        :facets="facets"
                        :selected-categories="selectedCategories"
                        :selected-brands="selectedBrands"
                        :selected-attribute-ids="selectedAttributes"
                        :price-range="filters.price_range || ''"
                        :selected-rating="filters.rating"
                        @toggle-category="toggleListToken(selectedCategories, $event, 'categories')"
                        @toggle-brand="toggleListToken(selectedBrands, $event, 'brands')"
                        @toggle-attribute="toggleListToken(selectedAttributes, $event, 'attributes')"
                        @apply-price="applyFilters({ price_range: $event || undefined })"
                        @select-rating="applyFilters({ rating: $event || undefined })"
                        @reset="resetAll"
                    />
                </div>
            </aside>

            <!-- Results Area -->
            <div class="lg:tw-col-span-9 tw-min-w-0">
                <SortBar
                    :total="total"
                    :sort-by="filters.sort_by || 'latest'"
                    :per-page="Number(filters.per_page || 20)"
                    :view-mode="viewMode"
                    @update:sort-by="applyFilters({ sort_by: $event === 'latest' ? undefined : $event })"
                    @update:per-page="applyFilters({ per_page: $event === 20 ? undefined : $event })"
                    @update:view-mode="viewMode = $event"
                    @open-mobile-filters="mobileFiltersOpen = true"
                />

                <ActiveFilters
                    :filters="filters"
                    :categories="selectedCategories"
                    :brands="selectedBrands"
                    :attribute-tokens="selectedAttributes"
                    @remove="handleRemoveChip"
                    @clear-all="resetAll"
                />

                <Skeleton
                    v-if="pageLoading"
                    :variant="viewMode === 'list' ? 'row' : 'card'"
                    :count="viewMode === 'list' ? 6 : 8"
                    grid="tw-grid-cols-2 sm:tw-grid-cols-3 xl:tw-grid-cols-4"
                />

                <div
                    v-else-if="items.length === 0"
                    class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-12 tw-text-center tw-space-y-3"
                >
                    <div class="tw-w-14 tw-h-14 tw-mx-auto tw-rounded-full tw-bg-gray-100 tw-flex tw-items-center tw-justify-center tw-text-gray-400">
                        <i class="fas fa-search tw-text-xl" />
                    </div>
                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('No products found') }}</h2>
                    <p class="tw-text-xs tw-text-gray-500">
                        {{ t('Try adjusting your search or filter criteria.') }}
                    </p>
                    <button
                        type="button"
                        class="tw-inline-block tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                        @click="resetAll"
                    >
                        {{ t('Reset Filters') }}
                    </button>
                </div>

                <div
                    v-else-if="viewMode === 'list'"
                    class="tw-space-y-4"
                >
                    <ProductCard
                        v-for="product in items"
                        :key="product.id"
                        :product="product"
                        variant="list"
                    />
                </div>

                <div
                    v-else
                    class="tw-grid tw-grid-cols-2 sm:tw-grid-cols-3 xl:tw-grid-cols-4 tw-gap-4"
                >
                    <ProductCard
                        v-for="product in items"
                        :key="product.id"
                        :product="product"
                    />
                </div>

                <Pagination :paginator="products" />
            </div>
        </div>

        <!-- Mobile Filters Drawer -->
        <Drawer v-model:show="mobileFiltersOpen" :title="t('Filters')" side="left">
            <FilterSidebar
                :facets="facets"
                :selected-categories="selectedCategories"
                :selected-brands="selectedBrands"
                :selected-attribute-ids="selectedAttributes"
                :price-range="filters.price_range || ''"
                :selected-rating="filters.rating"
                @toggle-category="toggleListToken(selectedCategories, $event, 'categories')"
                @toggle-brand="toggleListToken(selectedBrands, $event, 'brands')"
                @toggle-attribute="toggleListToken(selectedAttributes, $event, 'attributes')"
                @apply-price="applyFilters({ price_range: $event || undefined })"
                @select-rating="applyFilters({ rating: $event || undefined })"
                @reset="
                    resetAll();
                    mobileFiltersOpen = false;
                "
            />
        </Drawer>
    </div>
</template>
