<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { resolveSectionComponent } from '@storefront/Components/Home/sectionMap';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Rating from '@storefront/Components/Product/Rating.vue';
import ProductCard from '@storefront/Components/Product/ProductCard.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import Drawer from '@storefront/Components/UI/Drawer.vue';
import FilterSidebar from '@storefront/Components/Filters/FilterSidebar.vue';
import ActiveFilters from '@storefront/Components/Filters/ActiveFilters.vue';
import SortBar from '@storefront/Components/Filters/SortBar.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';
import Skeleton from '@storefront/Components/UI/Skeleton.vue';
import { usePageLoading } from '@shared/composables/usePageLoading';

const { loading: pageLoading } = usePageLoading();

const props = defineProps({
    vendor: { type: Object, required: true },
    sections: { type: Array, default: () => [] },
    products: { type: Object, required: true },
    facets: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const activeTab = ref(props.sections?.length > 0 ? 'home' : 'products');
const viewMode = ref('grid');
const mobileFiltersOpen = ref(false);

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
    activeTab.value = 'products';
    const merged = {
        keyword: props.filters.keyword || undefined,
        categories: props.filters.categories || undefined,
        brands: props.filters.brands || undefined,
        attributes: props.filters.attributes || undefined,
        price_range: props.filters.price_range || undefined,
        rating: props.filters.rating || undefined,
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

    router.get(route('shop.show', props.vendor.slug), clean, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function toggleListToken(list, token, key) {
    const next = list.includes(token) ? list.filter((x) => x !== token) : [...list, token];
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
    router.get(route('shop.show', props.vendor.slug), {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <SeoHead :title="vendor.name" :description="vendor.description || t('Shop products from :name.', { name: vendor.name })" :image="vendor.cover_url || vendor.logo_url || ''" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: vendor.name }]" />

        <!-- Shop Banner Header -->
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-overflow-hidden">
            <div class="tw-h-40 sm:tw-h-56 tw-bg-gray-900 tw-relative">
                <img
                    v-if="vendor.cover_url"
                    :src="vendor.cover_url"
                    :alt="vendor.name"
                    class="tw-w-full tw-h-full tw-object-cover"
                />
            </div>

            <div class="tw-p-5 tw-flex flex-col sm:tw-flex-row sm:tw-items-center tw-justify-between tw-gap-4">
                <div class="tw-flex tw-items-center tw-gap-4">
                    <div class="tw-w-16 tw-h-16 sm:tw-w-20 sm:tw-h-20 tw-rounded-full tw-border-4 tw-border-white tw-bg-gray-100 tw-shadow tw-overflow-hidden -tw-mt-12 tw-relative tw-shrink-0 tw-flex tw-items-center tw-justify-center">
                        <img
                            v-if="vendor.logo_url"
                            :src="vendor.logo_url"
                            :alt="vendor.name"
                            class="tw-w-full tw-h-full tw-object-cover"
                        />
                        <i v-else class="fas fa-store tw-text-2xl tw-text-gray-400" />
                    </div>

                    <div class="tw-space-y-1">
                        <div class="tw-flex tw-items-center tw-gap-2">
                            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ vendor.name }}</h1>
                            <span
                                v-if="vendor.is_verified"
                                class="tw-px-2 py-0.5 tw-rounded-full tw-bg-emerald-50 tw-text-emerald-700 tw-text-[10px] tw-font-bold"
                            >
                                <i class="fas fa-check-circle tw-me-1" />{{ t('Verified') }}
                            </span>
                        </div>
                        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-text-xs tw-text-gray-500">
                            <Rating :rating="vendor.rating_avg" :count="vendor.rating_count" />
                            <span v-if="vendor.city_name || vendor.country_name">
                                <i class="fas fa-map-marker-alt tw-me-1" />
                                {{ [vendor.city_name, vendor.country_name].filter(Boolean).join(', ') }}
                            </span>
                            <span>{{ vendor.products_count }} {{ t('products') }}</span>
                        </div>
                    </div>
                </div>

                <div class="tw-flex tw-items-center tw-gap-2 tw-text-xs">
                    <button
                        v-if="sections.length > 0"
                        type="button"
                        class="tw-px-4 tw-py-2 tw-rounded-md tw-font-semibold"
                        :class="activeTab === 'home' ? 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-900' : 'tw-border tw-border-gray-300 tw-text-gray-700'"
                        @click="activeTab = 'home'"
                    >
                        {{ t('Store Home') }}
                    </button>
                    <button
                        type="button"
                        class="tw-px-4 tw-py-2 tw-rounded-md tw-font-semibold"
                        :class="activeTab === 'products' ? 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-900' : 'tw-border tw-border-gray-300 tw-text-gray-700'"
                        @click="activeTab = 'products'"
                    >
                        {{ t('All Products') }}
                    </button>
                    <Link
                        :href="vendor.profile_url"
                        class="tw-px-4 tw-py-2 tw-rounded-md tw-border tw-border-gray-300 tw-text-gray-700 hover:tw-bg-gray-50 tw-font-semibold"
                    >
                        {{ t('Store Profile') }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Decorated Sections -->
        <div v-if="activeTab === 'home' && sections.length > 0" class="tw-space-y-4">
            <template v-for="section in sections" :key="section.id || section.component">
                <component
                    :is="resolveSectionComponent(section.component)"
                    v-if="resolveSectionComponent(section.component)"
                    :title="section.title"
                    :settings="section.settings"
                    :data="section.data"
                />
            </template>
        </div>

        <!-- Catalog With Filters -->
        <div v-else class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-6">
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
                    :filters="{ ...filters, vendor: undefined }"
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

                <div v-else-if="items.length === 0" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-12 tw-text-center tw-text-xs tw-text-gray-500">
                    {{ t('No products available in this store yet.') }}
                </div>

                <div v-else-if="viewMode === 'list'" class="tw-space-y-4">
                    <ProductCard v-for="product in items" :key="product.id" :product="product" variant="list" />
                </div>

                <div v-else class="tw-grid tw-grid-cols-2 sm:tw-grid-cols-3 xl:tw-grid-cols-4 tw-gap-4">
                    <ProductCard v-for="product in items" :key="product.id" :product="product" />
                </div>

                <Pagination :paginator="products" />
            </div>
        </div>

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
                @reset="resetAll(); mobileFiltersOpen = false"
            />
        </Drawer>
    </div>
</template>
