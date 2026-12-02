<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import { useCartStore } from '@storefront/stores/cart';
import { useCompareStore } from '@storefront/stores/compare';
import { useUiStore } from '@storefront/stores/ui';
import Price from './Price.vue';
import Rating from './Rating.vue';

const props = defineProps({
    product: { type: Object, required: true },
    variant: { type: String, default: 'grid' }, // grid | list | compact
});

const page = usePage();
const { t } = useTrans();
const toast = useToast();
const cart = useCartStore();
const compare = useCompareStore();
const ui = useUiStore();

const hovered = ref(false);
const adding = ref(false);
const wishlistedOverride = ref(null);

const isWishlisted = computed(() => {
    if (wishlistedOverride.value !== null) {
        return wishlistedOverride.value;
    }
    const ids = page.props.wishlist?.ids || [];
    return ids.includes(props.product.id);
});

const isCompared = computed(() => compare.has(props.product.id));

const displayImage = computed(() => {
    if (hovered.value && props.product.hover_url) {
        return props.product.hover_url;
    }
    return props.product.thumb_url || '/themes/storefront/assets/img/placeholder.svg';
});

async function toggleWishlist() {
    if (!page.props.auth?.user) {
        toast.info(t('Please sign in to save items to your wishlist.'));
        router.visit(route('login'));
        return;
    }
    try {
        const { data } = await http.post(route('wishlist.toggle', props.product.id));
        wishlistedOverride.value = Boolean(data.wishlisted);
        toast[data.wishlisted ? 'success' : 'info'](data.message);
    } catch {
        toast.error(t('Unable to update wishlist.'));
    }
}

async function addToCart() {
    if (props.product.is_variable) {
        router.visit(props.product.url || route('products.show', props.product.slug));
        return;
    }
    adding.value = true;
    try {
        await cart.add({ productId: props.product.id, qty: 1 });
    } finally {
        adding.value = false;
    }
}
</script>

<template>
    <!-- List Variant -->
    <div
        v-if="variant === 'list'"
        class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 tw-flex tw-flex-col sm:tw-flex-row tw-gap-5 hover:tw-shadow-md tw-transition-shadow"
    >
        <Link
            :href="product.url || route('products.show', product.slug)"
            class="tw-relative tw-w-full sm:tw-w-48 tw-aspect-square tw-rounded-md tw-bg-gray-50 tw-overflow-hidden tw-shrink-0"
            @mouseenter="hovered = true"
            @mouseleave="hovered = false"
        >
            <img :src="displayImage" :alt="product.name" loading="lazy" class="tw-w-full tw-h-full tw-object-cover" />
            <div v-if="product.badges?.length" class="tw-absolute tw-top-2 tw-start-2 tw-flex tw-flex-col tw-gap-1">
                <span
                    v-for="badge in product.badges"
                    :key="badge.type"
                    class="tw-px-2 tw-py-0.5 tw-text-[10px] tw-font-bold tw-rounded"
                    :class="badge.type === 'sale' ? 'tw-bg-red-500 tw-text-white' : badge.type === 'out_of_stock' ? 'tw-bg-gray-800 tw-text-white' : 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-900'"
                >
                    {{ badge.label }}
                </span>
            </div>
        </Link>

        <div class="tw-flex-1 tw-flex tw-flex-col tw-justify-between tw-min-w-0">
            <div class="tw-space-y-2">
                <Link
                    v-if="product.vendor"
                    :href="product.vendor.url"
                    class="tw-text-xs tw-text-gray-500 hover:tw-text-gray-900"
                >
                    {{ product.vendor.name }}
                </Link>
                <Link
                    :href="product.url || route('products.show', product.slug)"
                    class="tw-block tw-text-base tw-font-semibold tw-text-gray-900 hover:tw-underline"
                >
                    {{ product.name }}
                </Link>
                <Rating :rating="product.rating_avg" :count="product.rating_count" />
                <Price
                    :regular-price="product.regular_price"
                    :sale-price="product.sale_price"
                    :effective-price="product.effective_price"
                    :min-price="product.min_price"
                    :max-price="product.max_price"
                    :is-variable="product.is_variable"
                    size="md"
                />
            </div>

            <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-pt-4">
                <button
                    type="button"
                    :disabled="!product.in_stock || adding"
                    class="tw-px-4 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-50"
                    @click="addToCart"
                >
                    {{ product.is_variable ? t('Select Options') : product.in_stock ? t('Add to Cart') : t('Out of Stock') }}
                </button>
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-rounded tw-border tw-border-gray-200 tw-flex tw-items-center tw-justify-center hover:tw-bg-gray-100"
                    :class="{ 'tw-text-red-500': isWishlisted }"
                    :aria-label="t('Wishlist')"
                    @click="toggleWishlist"
                >
                    <i :class="isWishlisted ? 'fas fa-heart' : 'far fa-heart'" />
                </button>
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-rounded tw-border tw-border-gray-200 tw-flex tw-items-center tw-justify-center hover:tw-bg-gray-100"
                    :class="{ 'tw-text-amber-600 tw-border-amber-400': isCompared }"
                    :aria-label="t('Compare')"
                    @click="compare.toggle(product.id)"
                >
                    <i class="fas fa-exchange-alt tw-text-xs" />
                </button>
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-rounded tw-border tw-border-gray-200 tw-flex tw-items-center tw-justify-center hover:tw-bg-gray-100"
                    :aria-label="t('Quick View')"
                    @click="ui.openQuickView(product.slug)"
                >
                    <i class="far fa-eye tw-text-xs" />
                </button>
            </div>
        </div>
    </div>

    <!-- Compact Variant -->
    <div
        v-else-if="variant === 'compact'"
        class="tw-flex tw-items-center tw-gap-3 tw-bg-white tw-border tw-border-gray-200 tw-rounded-md tw-p-2.5 hover:tw-shadow-sm tw-transition"
    >
        <Link
            :href="product.url || route('products.show', product.slug)"
            class="tw-w-16 tw-h-16 tw-rounded tw-bg-gray-50 tw-overflow-hidden tw-shrink-0"
        >
            <img :src="displayImage" :alt="product.name" loading="lazy" class="tw-w-full tw-h-full tw-object-cover" />
        </Link>
        <div class="tw-min-w-0 tw-flex-1">
            <Link
                :href="product.url || route('products.show', product.slug)"
                class="tw-block tw-text-xs tw-font-semibold tw-text-gray-900 tw-line-clamp-2 hover:tw-underline"
            >
                {{ product.name }}
            </Link>
            <Price
                class="tw-mt-1"
                :regular-price="product.regular_price"
                :sale-price="product.sale_price"
                :effective-price="product.effective_price"
                :min-price="product.min_price"
                :max-price="product.max_price"
                :is-variable="product.is_variable"
                size="sm"
            />
        </div>
    </div>

    <!-- Default Grid Variant -->
    <div
        v-else
        class="tw-group tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden tw-flex tw-flex-col hover:tw-shadow-md tw-transition-shadow"
        @mouseenter="hovered = true"
        @mouseleave="hovered = false"
    >
        <div class="tw-relative tw-aspect-square tw-bg-gray-50 tw-overflow-hidden">
            <Link :href="product.url || route('products.show', product.slug)" class="tw-block tw-w-full tw-h-full">
                <img
                    :src="displayImage"
                    :alt="product.name"
                    loading="lazy"
                    class="tw-w-full tw-h-full tw-object-cover group-hover:tw-scale-105 tw-transition-transform tw-duration-300"
                />
            </Link>

            <!-- Badges -->
            <div v-if="product.badges?.length" class="tw-absolute tw-top-2.5 tw-start-2.5 tw-flex tw-flex-col tw-gap-1">
                <span
                    v-for="badge in product.badges"
                    :key="badge.type"
                    class="tw-px-2 tw-py-0.5 tw-text-[10px] tw-font-bold tw-rounded"
                    :class="badge.type === 'sale' ? 'tw-bg-red-500 tw-text-white' : badge.type === 'out_of_stock' ? 'tw-bg-gray-800 tw-text-white' : 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-900'"
                >
                    {{ badge.label }}
                </span>
            </div>

            <!-- Hover Actions -->
            <div class="tw-absolute tw-top-2.5 tw-end-2.5 tw-flex tw-flex-col tw-gap-1.5 tw-opacity-100 sm:tw-opacity-0 sm:group-hover:tw-opacity-100 tw-transition-opacity">
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-rounded-full tw-bg-white tw-shadow tw-flex tw-items-center tw-justify-center tw-text-gray-700 hover:tw-bg-[#fcca19] hover:tw-text-gray-900"
                    :class="{ 'tw-text-red-500': isWishlisted }"
                    :aria-label="t('Wishlist')"
                    @click.prevent="toggleWishlist"
                >
                    <i :class="isWishlisted ? 'fas fa-heart tw-text-xs' : 'far fa-heart tw-text-xs'" />
                </button>
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-rounded-full tw-bg-white tw-shadow tw-flex tw-items-center tw-justify-center tw-text-gray-700 hover:tw-bg-[#fcca19] hover:tw-text-gray-900"
                    :class="{ 'tw-text-amber-600': isCompared }"
                    :aria-label="t('Compare')"
                    @click.prevent="compare.toggle(product.id)"
                >
                    <i class="fas fa-exchange-alt tw-text-xs" />
                </button>
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-rounded-full tw-bg-white tw-shadow tw-flex tw-items-center tw-justify-center tw-text-gray-700 hover:tw-bg-[#fcca19] hover:tw-text-gray-900"
                    :aria-label="t('Quick View')"
                    @click.prevent="ui.openQuickView(product.slug)"
                >
                    <i class="far fa-eye tw-text-xs" />
                </button>
            </div>
        </div>

        <div class="tw-p-3.5 tw-flex-1 tw-flex tw-flex-col tw-justify-between tw-gap-2">
            <div class="tw-space-y-1.5">
                <Rating :rating="product.rating_avg" :count="product.rating_count" />
                <Link
                    :href="product.url || route('products.show', product.slug)"
                    class="tw-block tw-text-sm tw-font-medium tw-text-gray-900 hover:tw-underline tw-line-clamp-2 tw-min-h-[2.5rem]"
                >
                    {{ product.name }}
                </Link>
                <Price
                    :regular-price="product.regular_price"
                    :sale-price="product.sale_price"
                    :effective-price="product.effective_price"
                    :min-price="product.min_price"
                    :max-price="product.max_price"
                    :is-variable="product.is_variable"
                    size="sm"
                />
            </div>

            <button
                type="button"
                :disabled="!product.in_stock || adding"
                class="tw-w-full tw-mt-1 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19]/90 hover:tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold tw-transition disabled:tw-opacity-50"
                @click="addToCart"
            >
                {{
                    adding
                        ? t('Adding...')
                        : product.is_variable
                          ? t('Select Options')
                          : product.in_stock
                            ? t('Add to Cart')
                            : t('Out of Stock')
                }}
            </button>
        </div>
    </div>
</template>
