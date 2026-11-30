<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';
import { useCartStore } from '@storefront/stores/cart';
import { useUiStore } from '@storefront/stores/ui';
import Modal from '@storefront/Components/UI/Modal.vue';
import ProductGallery from './ProductGallery.vue';
import Price from './Price.vue';
import Rating from './Rating.vue';
import VariationSelector from './VariationSelector.vue';
import QuantityInput from './QuantityInput.vue';

const { t } = useTrans();
const cart = useCartStore();
const ui = useUiStore();

const loading = ref(false);
const product = ref(null);
const selectedVariation = ref(null);
const qty = ref(1);
const adding = ref(false);

const isOpen = computed({
    get: () => Boolean(ui.quickViewSlug),
    set: (val) => {
        if (!val) {
            ui.closeQuickView();
        }
    },
});

watch(
    () => ui.quickViewSlug,
    async (slug) => {
        if (!slug) {
            product.value = null;
            selectedVariation.value = null;
            qty.value = 1;
            return;
        }

        loading.value = true;
        try {
            const { data } = await http.get(route('ajax.products.quick-view', slug));
            product.value = data.product || null;
            qty.value = product.value?.stock?.min_order_qty || 1;
        } catch {
            ui.closeQuickView();
        } finally {
            loading.value = false;
        }
    },
);

const effectiveInStock = computed(() => {
    if (!product.value) {
        return false;
    }
    if (product.value.type === 'variable') {
        return Boolean(selectedVariation.value?.in_stock);
    }
    return Boolean(product.value.stock?.in_stock);
});

const maxQty = computed(() => {
    if (product.value?.type === 'variable') {
        return selectedVariation.value?.stock_qty || null;
    }
    return product.value?.stock?.max_order_qty || null;
});

async function handleAddToCart() {
    if (!product.value) {
        return;
    }
    adding.value = true;
    try {
        await cart.add({
            productId: product.value.id,
            variationId: selectedVariation.value?.id || null,
            qty: qty.value,
        });
        ui.closeQuickView();
    } finally {
        adding.value = false;
    }
}
</script>

<template>
    <Modal v-model:show="isOpen" size="xl">
        <div v-if="loading" class="tw-py-16 tw-text-center tw-text-sm tw-text-gray-500">
            {{ t('Loading product...') }}
        </div>

        <div v-else-if="product" class="tw-grid tw-grid-cols-1 md:tw-grid-cols-12 tw-gap-6">
            <div class="md:tw-col-span-5">
                <ProductGallery
                    :gallery="product.gallery"
                    :active-image-url="selectedVariation?.image_url || null"
                    :product-name="product.name"
                />
            </div>

            <div class="md:tw-col-span-7 tw-space-y-4">
                <div>
                    <Link
                        :href="product.url"
                        class="tw-text-xl tw-font-bold tw-text-gray-900 hover:tw-underline"
                        @click="ui.closeQuickView()"
                    >
                        {{ product.name }}
                    </Link>
                    <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-mt-2">
                        <Rating :rating="product.rating_avg" :count="product.rating_count" />
                        <span
                            class="tw-px-2 py-0.5 tw-rounded tw-text-[11px] tw-font-semibold"
                            :class="effectiveInStock ? 'tw-bg-emerald-50 tw-text-emerald-700' : 'tw-bg-red-50 tw-text-red-700'"
                        >
                            {{ effectiveInStock ? t('In Stock') : t('Out of Stock') }}
                        </span>
                    </div>
                </div>

                <Price
                    :regular-price="selectedVariation ? selectedVariation.price : product.regular_price"
                    :sale-price="selectedVariation ? selectedVariation.sale_price : product.sale_price"
                    :effective-price="selectedVariation ? selectedVariation.effective_price : product.effective_price"
                    :min-price="product.min_price"
                    :max-price="product.max_price"
                    :is-variable="product.type === 'variable' && !selectedVariation"
                    size="lg"
                />

                <p
                    v-if="product.short_description"
                    class="tw-text-xs tw-text-gray-600 tw-leading-relaxed"
                    v-html="product.short_description"
                />

                <VariationSelector
                    v-if="product.type === 'variable'"
                    v-model="selectedVariation"
                    :matrix="product.variation_matrix"
                />

                <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-pt-2">
                    <QuantityInput
                        v-model="qty"
                        :min="product.stock?.min_order_qty || 1"
                        :max="maxQty"
                        :disabled="!effectiveInStock"
                    />

                    <button
                        type="button"
                        :disabled="!effectiveInStock || adding"
                        class="tw-flex-1 tw-min-w-[160px] tw-h-10 tw-px-5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-50"
                        @click="handleAddToCart"
                    >
                        {{ adding ? t('Adding...') : t('Add to Cart') }}
                    </button>
                </div>

                <div class="tw-pt-2 tw-border-t tw-border-gray-100">
                    <Link
                        :href="product.url"
                        class="tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-950 hover:tw-underline"
                        @click="ui.closeQuickView()"
                    >
                        {{ t('View Full Product Details') }}
                        <i class="fas fa-arrow-right tw-ms-1 rtl:tw-rotate-180" />
                    </Link>
                </div>
            </div>
        </div>
    </Modal>
</template>
