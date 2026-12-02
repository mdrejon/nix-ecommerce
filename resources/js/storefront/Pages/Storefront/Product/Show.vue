<script setup>
import { computed, onMounted, ref } from 'vue';
import { Deferred, Link, router, usePage } from '@inertiajs/vue3';
import SeoHead from '@storefront/Components/SeoHead.vue';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import { useCartStore } from '@storefront/stores/cart';
import { useCompareStore } from '@storefront/stores/compare';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Tabs from '@storefront/Components/UI/Tabs.vue';
import ProductGallery from '@storefront/Components/Product/ProductGallery.vue';
import Price from '@storefront/Components/Product/Price.vue';
import Rating from '@storefront/Components/Product/Rating.vue';
import VariationSelector from '@storefront/Components/Product/VariationSelector.vue';
import QuantityInput from '@storefront/Components/Product/QuantityInput.vue';
import ProductCarousel from '@storefront/Components/Product/ProductCarousel.vue';
import ProductReviews from '@storefront/Components/Product/ProductReviews.vue';
import WholesalePanel from '@storefront/Components/Product/WholesalePanel.vue';
import Skeleton from '@storefront/Components/UI/Skeleton.vue';

const props = defineProps({
    product: { type: Object, required: true },
    related: { type: Array, default: undefined },
    upsells: { type: Array, default: undefined },
    reviews: { type: Object, default: () => ({ summary: {}, data: [] }) },
    breadcrumbs: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const { t } = useTrans();
const toast = useToast();
const cart = useCartStore();
const compare = useCompareStore();

const selectedVariation = ref(null);
const qty = ref(props.product.stock?.min_order_qty || 1);
const adding = ref(false);
const buying = ref(false);
const activeTab = ref('description');
const wishlisted = ref((page.props.wishlist?.ids || []).includes(props.product.id));
const recentlyViewed = ref([]);
const groupQtys = ref(
    Object.fromEntries((props.product.grouped_items || []).map((g) => [g.product.id, g.default_qty || 1])),
);

const isVariable = computed(() => props.product.type === 'variable');
const isGrouped = computed(() => props.product.type === 'grouped');
const isExternal = computed(() => props.product.type === 'external');

const effectiveInStock = computed(() => {
    if (isVariable.value) {
        return Boolean(selectedVariation.value?.in_stock);
    }
    return Boolean(props.product.stock?.in_stock);
});

const maxQty = computed(() => {
    if (isVariable.value) {
        return selectedVariation.value?.stock_qty || null;
    }
    return props.product.stock?.max_order_qty || null;
});

const effectiveSku = computed(() => selectedVariation.value?.sku || props.product.sku);

const tabsList = computed(() => {
    const items = [{ key: 'description', label: t('Description') }];
    if (props.product.attributes?.length || props.product.specs?.weight || props.product.custom_fields?.length) {
        items.push({ key: 'specifications', label: t('Specifications') });
    }
    items.push({ key: 'reviews', label: t('Reviews'), count: props.reviews?.summary?.count ?? props.product.rating_count });
    if (props.product.vendor) {
        items.push({ key: 'vendor', label: t('Vendor Info') });
    }
    return items;
});

async function handleAddToCart(redirectToCheckout = false) {
    if (redirectToCheckout) {
        buying.value = true;
    } else {
        adding.value = true;
    }

    try {
        if (isGrouped.value && props.product.grouped_items?.length) {
            for (const g of props.product.grouped_items) {
                const count = Number(groupQtys.value[g.product.id] || 0);
                if (count > 0) {
                    await cart.add({ productId: g.product.id, qty: count, openDrawer: false });
                }
            }
            if (!redirectToCheckout) {
                await cart.fetch();
            }
        } else {
            await cart.add({
                productId: props.product.id,
                variationId: selectedVariation.value?.id || null,
                qty: qty.value,
                openDrawer: !redirectToCheckout,
            });
        }

        if (redirectToCheckout) {
            router.visit(route('checkout.index'));
        }
    } finally {
        adding.value = false;
        buying.value = false;
    }
}

async function toggleWishlist() {
    if (!page.props.auth?.user) {
        toast.info(t('Please sign in to save items to your wishlist.'));
        router.visit(route('login'));
        return;
    }
    try {
        const { data } = await http.post(route('wishlist.toggle', props.product.id));
        wishlisted.value = Boolean(data.wishlisted);
        toast[data.wishlisted ? 'success' : 'info'](data.message);
    } catch {
        toast.error(t('Unable to update wishlist.'));
    }
}

function trackRecentlyViewed() {
    try {
        const key = 'nix_recently_viewed';
        const stored = JSON.parse(localStorage.getItem(key) || '[]');
        const others = (Array.isArray(stored) ? stored : [])
            .map(Number)
            .filter((id) => id > 0 && id !== props.product.id);
        const updated = [props.product.id, ...others].slice(0, 8);
        localStorage.setItem(key, JSON.stringify(updated));

        if (others.length > 0) {
            http.get(route('ajax.compare'), { params: { ids: others.slice(0, 4) } })
                .then(({ data }) => {
                    recentlyViewed.value = data.products || [];
                })
                .catch(() => {});
        }
    } catch {
        // Ignore storage failures.
    }
}

onMounted(trackRecentlyViewed);
</script>

<template>
    <SeoHead
        type="product"
        :title="seo?.title || product.name"
        :description="seo?.description || product.short_description || ''"
        :image="seo?.og_image || product.thumb_url || ''"
        :canonical="seo?.canonical || product.url"
        :json-ld="[seo?.json_ld, seo?.breadcrumb_json_ld].filter(Boolean)"
    />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-10">
        <Breadcrumb :items="breadcrumbs" />

        <!-- Primary Product Block -->
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-4 sm:tw-p-6 lg:tw-p-8">
            <div class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-8">
                <!-- Gallery -->
                <div class="lg:tw-col-span-5">
                    <ProductGallery
                        :gallery="product.gallery"
                        :active-image-url="selectedVariation?.image_url || null"
                        :product-name="product.name"
                        :video-url="product.video_url"
                    />
                </div>

                <!-- Summary & Actions -->
                <div class="lg:tw-col-span-7 tw-space-y-5">
                    <div class="tw-space-y-2">
                        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-text-xs">
                            <Link
                                v-if="product.brand"
                                :href="route('search.products', { brands: product.brand.slug })"
                                class="tw-px-2 py-0.5 tw-rounded tw-bg-gray-100 tw-text-gray-700 tw-font-medium hover:tw-bg-gray-200"
                            >
                                {{ product.brand.name }}
                            </Link>
                            <span
                                v-if="product.is_downloadable || product.is_virtual"
                                class="tw-px-2 py-0.5 tw-rounded tw-bg-indigo-50 tw-text-indigo-700 tw-font-semibold"
                            >
                                {{ t('Digital Product') }}
                            </span>
                            <span
                                v-if="product.discount_percent > 0"
                                class="tw-px-2 py-0.5 tw-rounded tw-bg-red-500 tw-text-white tw-font-bold"
                            >
                                -{{ product.discount_percent }}%
                            </span>
                        </div>

                        <h1 class="tw-text-2xl sm:tw-text-3xl tw-font-bold tw-text-gray-900 tw-leading-snug">
                            {{ product.name }}
                        </h1>

                        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-4 tw-text-xs tw-text-gray-500">
                            <Rating :rating="product.rating_avg" :count="product.rating_count" />
                            <span v-if="effectiveSku">{{ t('SKU') }}: <strong class="tw-text-gray-800">{{ effectiveSku }}</strong></span>
                            <span
                                class="tw-px-2 tw-py-0.5 tw-rounded tw-font-semibold"
                                :class="effectiveInStock ? 'tw-bg-emerald-50 tw-text-emerald-700' : 'tw-bg-red-50 tw-text-red-700'"
                            >
                                {{ effectiveInStock ? t('In Stock') : t('Out of Stock') }}
                                <template v-if="effectiveInStock && !product.stock?.hide_stock && (isVariable ? selectedVariation?.stock_qty : product.stock?.qty)">
                                    ({{ isVariable ? selectedVariation.stock_qty : product.stock.qty }})
                                </template>
                            </span>
                        </div>
                    </div>

                    <div class="tw-py-3 tw-border-y tw-border-gray-100">
                        <Price
                            :regular-price="selectedVariation ? selectedVariation.price : product.regular_price"
                            :sale-price="selectedVariation ? selectedVariation.sale_price : product.sale_price"
                            :effective-price="selectedVariation ? selectedVariation.effective_price : product.effective_price"
                            :min-price="product.min_price"
                            :max-price="product.max_price"
                            :is-variable="isVariable && !selectedVariation"
                            size="lg"
                        />
                    </div>

                    <div
                        v-if="product.short_description"
                        class="tw-text-sm tw-text-gray-600 tw-leading-relaxed"
                        v-html="product.short_description"
                    />

                    <!-- Variable Product Selector -->
                    <VariationSelector
                        v-if="isVariable"
                        v-model="selectedVariation"
                        :matrix="product.variation_matrix"
                    />

                    <!-- Grouped Products Selector -->
                    <div v-if="isGrouped && product.grouped_items?.length" class="tw-space-y-2.5 tw-border tw-border-gray-200 tw-rounded-lg tw-p-3.5">
                        <h3 class="tw-text-xs tw-font-bold tw-text-gray-800 tw-uppercase">{{ t('Included Items') }}</h3>
                        <div
                            v-for="item in product.grouped_items"
                            :key="item.id"
                            class="tw-flex tw-items-center tw-justify-between tw-gap-3 tw-text-xs"
                        >
                            <Link :href="item.product.url" class="tw-font-medium tw-text-gray-800 hover:tw-underline tw-flex-1 tw-truncate">
                                {{ item.product.name }}
                            </Link>
                            <Price :effective-price="item.product.effective_price" size="sm" />
                            <QuantityInput v-model="groupQtys[item.product.id]" :min="0" />
                        </div>
                    </div>

                    <!-- Purchase Actions -->
                    <div v-if="isExternal" class="tw-pt-2">
                        <a
                            :href="product.external_url || '#'"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="tw-inline-flex tw-items-center tw-gap-2 tw-px-6 tw-py-3 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
                        >
                            <span>{{ product.external_button_text || t('Buy from External Store') }}</span>
                            <i class="fas fa-external-link-alt tw-text-xs" />
                        </a>
                    </div>

                    <div v-else class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-pt-2">
                        <QuantityInput
                            v-if="!isGrouped"
                            v-model="qty"
                            :min="product.stock?.min_order_qty || 1"
                            :max="maxQty"
                            :disabled="!effectiveInStock || product.stock?.sold_individually"
                        />

                        <button
                            type="button"
                            :disabled="(!isGrouped && !effectiveInStock) || adding"
                            class="tw-flex-1 tw-min-w-[160px] tw-h-11 tw-px-6 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-50"
                            @click="handleAddToCart(false)"
                        >
                            {{ adding ? t('Adding...') : t('Add to Cart') }}
                        </button>

                        <button
                            type="button"
                            :disabled="(!isGrouped && !effectiveInStock) || buying"
                            class="tw-h-11 tw-px-5 tw-rounded-md tw-bg-gray-900 tw-text-white tw-text-sm tw-font-bold hover:tw-bg-gray-800 disabled:tw-opacity-50"
                            @click="handleAddToCart(true)"
                        >
                            {{ buying ? t('Processing...') : t('Buy Now') }}
                        </button>

                        <button
                            type="button"
                            class="tw-w-11 tw-h-11 tw-rounded-md tw-border tw-border-gray-300 tw-flex tw-items-center tw-justify-center hover:tw-bg-gray-50"
                            :class="{ 'tw-text-red-500': wishlisted }"
                            :title="t('Wishlist')"
                            @click="toggleWishlist"
                        >
                            <i :class="wishlisted ? 'fas fa-heart' : 'far fa-heart'" />
                        </button>

                        <button
                            type="button"
                            class="tw-w-11 tw-h-11 tw-rounded-md tw-border tw-border-gray-300 tw-flex tw-items-center tw-justify-center hover:tw-bg-gray-50"
                            :class="{ 'tw-text-amber-600 tw-border-amber-400': compare.has(product.id) }"
                            :title="t('Compare')"
                            @click="compare.toggle(product.id)"
                        >
                            <i class="fas fa-exchange-alt" />
                        </button>
                    </div>

                    <!-- Wholesale tiers + RFQ (B2B module) -->
                    <WholesalePanel
                        v-if="!isExternal && !isGrouped"
                        :product="product"
                        :variation-id="selectedVariation?.id || null"
                        :qty="Number(qty) || 1"
                    />

                    <!-- Delivery / Warranty Meta -->
                    <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-3 tw-pt-3 tw-text-xs tw-text-gray-600">
                        <div v-if="product.estimated_delivery" class="tw-flex tw-items-center tw-gap-2 tw-bg-gray-50 tw-p-2.5 tw-rounded">
                            <i class="fas fa-truck tw-text-[#e0a800]" />
                            <span>{{ t('Est. Delivery') }}: <strong>{{ product.estimated_delivery }}</strong></span>
                        </div>
                        <div v-if="product.allow_cod" class="tw-flex tw-items-center tw-gap-2 tw-bg-gray-50 tw-p-2.5 tw-rounded">
                            <i class="fas fa-money-bill-wave tw-text-emerald-600" />
                            <span>{{ t('Cash on Delivery Available') }}</span>
                        </div>
                        <div v-if="product.is_refundable" class="tw-flex tw-items-center tw-gap-2 tw-bg-gray-50 tw-p-2.5 tw-rounded">
                            <i class="fas fa-undo tw-text-blue-600" />
                            <span>{{ product.refund_days }} {{ t('Days Easy Return') }}</span>
                        </div>
                        <div v-if="product.warranty?.period" class="tw-flex tw-items-center tw-gap-2 tw-bg-gray-50 tw-p-2.5 tw-rounded">
                            <i class="fas fa-shield-alt tw-text-gray-700" />
                            <span>{{ product.warranty.type_label || t('Warranty') }}: {{ product.warranty.period }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs: Description / Specs / Reviews / Vendor -->
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-4 sm:tw-p-6">
            <Tabs v-model="activeTab" :tabs="tabsList">
                <div v-if="activeTab === 'description'" class="tw-prose tw-max-w-none tw-text-sm tw-text-gray-700" v-html="product.description || product.short_description || t('No description available.')" />

                <div v-else-if="activeTab === 'specifications'" class="tw-overflow-x-auto">
                    <table class="tw-w-full tw-text-xs tw-text-start tw-divide-y tw-divide-gray-200">
                        <tbody class="tw-divide-y tw-divide-gray-100">
                            <tr v-for="attr in product.attributes" :key="attr.name">
                                <th class="tw-py-2.5 tw-pe-4 tw-font-semibold tw-text-gray-700 tw-w-48">{{ attr.name }}</th>
                                <td class="tw-py-2.5 tw-text-gray-600">{{ (attr.values || []).join(', ') }}</td>
                            </tr>
                            <tr v-if="product.specs?.weight">
                                <th class="tw-py-2.5 tw-pe-4 tw-font-semibold tw-text-gray-700">{{ t('Weight') }}</th>
                                <td class="tw-py-2.5 tw-text-gray-600">{{ product.specs.weight }}</td>
                            </tr>
                            <tr v-for="cf in product.custom_fields" :key="cf.key">
                                <th class="tw-py-2.5 tw-pe-4 tw-font-semibold tw-text-gray-700">{{ cf.name }}</th>
                                <td class="tw-py-2.5 tw-text-gray-600">{{ Array.isArray(cf.value) ? cf.value.join(', ') : cf.value }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <ProductReviews
                    v-else-if="activeTab === 'reviews'"
                    :product-slug="product.slug"
                    :initial-summary="reviews.summary"
                    :initial-reviews="reviews.data"
                />

                <div v-else-if="activeTab === 'vendor' && product.vendor" class="tw-flex tw-items-center tw-justify-between tw-gap-4">
                    <div class="tw-flex tw-items-center tw-gap-3">
                        <img
                            v-if="product.vendor.logo_url"
                            :src="product.vendor.logo_url"
                            :alt="product.vendor.name"
                            class="tw-w-14 tw-h-14 tw-rounded-full tw-object-cover tw-border tw-border-gray-200"
                        />
                        <div>
                            <h3 class="tw-text-base tw-font-bold tw-text-gray-900">{{ product.vendor.name }}</h3>
                            <Rating :rating="product.vendor.rating_avg" :count="product.vendor.rating_count" />
                        </div>
                    </div>
                    <Link
                        :href="product.vendor.url"
                        class="tw-px-4 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                    >
                        {{ t('Visit Store') }}
                    </Link>
                </div>
            </Tabs>
        </div>

        <Deferred :data="['related', 'upsells']">
            <template #fallback>
                <section class="tw-space-y-4" :aria-label="t('Related Products')">
                    <div class="tw-h-5 tw-w-48 tw-bg-gray-200 tw-rounded tw-animate-pulse" />
                    <Skeleton variant="card" :count="4" grid="tw-grid-cols-2 md:tw-grid-cols-4" />
                </section>
            </template>
            <ProductCarousel v-if="upsells?.length" :title="t('You May Also Like')" :products="upsells" />
            <ProductCarousel v-if="related?.length" :title="t('Related Products')" :products="related" />
        </Deferred>
        <ProductCarousel v-if="recentlyViewed.length" :title="t('Recently Viewed')" :products="recentlyViewed" />
    </div>
</template>
