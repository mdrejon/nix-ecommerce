<script setup>
import { computed, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useCartStore } from '@storefront/stores/cart';
import { useCompareStore } from '@storefront/stores/compare';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Price from '@storefront/Components/Product/Price.vue';
import Rating from '@storefront/Components/Product/Rating.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    products: { type: Array, default: () => [] },
});

const { t } = useTrans();
const cart = useCartStore();
const compare = useCompareStore();

watch(
    () => props.products,
    (list) => {
        if (Array.isArray(list)) {
            compare.setIds(list.map((p) => p.id));
        }
    },
    { immediate: true },
);

const attributeNames = computed(() => {
    const names = new Set();
    props.products.forEach((product) => {
        (product.attributes || []).forEach((attr) => names.add(attr.name));
    });
    return Array.from(names);
});

function getAttrValues(product, name) {
    const found = (product.attributes || []).find((a) => a.name === name);
    return found?.values?.join(', ') || '-';
}

async function removeProduct(productId) {
    await compare.toggle(productId);
    router.reload({ only: ['products'] });
}

async function clearAll() {
    await compare.clear();
    router.reload({ only: ['products'] });
}
</script>

<template>
    <SeoHead :title="t('Compare Products')" noindex />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Compare') }]" />

        <div class="tw-flex tw-items-center tw-justify-between">
            <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900">
                {{ t('Compare Products') }}
            </h1>
            <button
                v-if="products.length > 0"
                type="button"
                class="tw-text-xs tw-font-semibold tw-text-red-600 hover:tw-underline"
                @click="clearAll"
            >
                {{ t('Clear All') }}
            </button>
        </div>

        <div
            v-if="products.length === 0"
            class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-12 tw-text-center tw-space-y-4"
        >
            <i class="fas fa-exchange-alt tw-text-3xl tw-text-gray-300" />
            <h2 class="tw-text-lg tw-font-bold tw-text-gray-900">{{ t('No products to compare') }}</h2>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Add up to 4 products to compare their features side by side.') }}
            </p>
            <Link
                :href="route('search.products')"
                class="tw-inline-block tw-px-6 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
            >
                {{ t('Browse Products') }}
            </Link>
        </div>

        <div v-else class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-x-auto">
            <table class="tw-w-full tw-text-xs tw-text-start tw-border-collapse">
                <tbody class="tw-divide-y tw-divide-gray-200">
                    <tr>
                        <th class="tw-w-40 tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700 tw-align-top">
                            {{ t('Product') }}
                        </th>
                        <td
                            v-for="product in products"
                            :key="product.id"
                            class="tw-min-w-[200px] tw-p-4 tw-align-top tw-border-s tw-border-gray-100"
                        >
                            <div class="tw-space-y-3">
                                <div class="tw-relative tw-aspect-square tw-w-36 tw-mx-auto tw-rounded tw-bg-gray-50 tw-overflow-hidden">
                                    <img
                                        :src="product.thumb_url || '/themes/storefront/assets/img/placeholder.png'"
                                        :alt="product.name"
                                        class="tw-w-full tw-h-full tw-object-cover"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                    <button
                                        type="button"
                                        class="tw-absolute tw-top-1.5 tw-end-1.5 tw-w-6 tw-h-6 tw-rounded-full tw-bg-white tw-shadow tw-text-gray-500 hover:tw-text-red-600 tw-flex tw-items-center tw-justify-center"
                                        :aria-label="t('Remove :name from comparison', { name: product.name })"
                                        @click="removeProduct(product.id)"
                                    >
                                        <i class="fas fa-times tw-text-[10px]" />
                                    </button>
                                </div>
                                <Link :href="product.url" class="tw-block tw-text-sm tw-font-bold tw-text-gray-900 hover:tw-underline">
                                    {{ product.name }}
                                </Link>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ t('Price') }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            <Price
                                :regular-price="product.regular_price"
                                :sale-price="product.sale_price"
                                :effective-price="product.effective_price"
                                :min-price="product.min_price"
                                :max-price="product.max_price"
                                :is-variable="product.type === 'variable'"
                                size="sm"
                            />
                        </td>
                    </tr>

                    <tr>
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ t('Rating') }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            <Rating :rating="product.rating_avg" :count="product.rating_count" />
                        </td>
                    </tr>

                    <tr>
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ t('Availability') }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            <span
                                class="tw-px-2 py-0.5 tw-rounded tw-font-semibold"
                                :class="product.stock?.in_stock ? 'tw-bg-emerald-50 tw-text-emerald-700' : 'tw-bg-red-50 tw-text-red-700'"
                            >
                                {{ product.stock?.in_stock ? t('In Stock') : t('Out of Stock') }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ t('Brand') }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            {{ product.brand?.name || '-' }}
                        </td>
                    </tr>

                    <tr>
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ t('Store') }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            {{ product.vendor?.name || t('In-House') }}
                        </td>
                    </tr>

                    <tr v-for="attrName in attributeNames" :key="attrName">
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ attrName }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            {{ getAttrValues(product, attrName) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="tw-p-4 tw-bg-gray-50 tw-font-bold tw-text-gray-700">{{ t('Action') }}</th>
                        <td v-for="product in products" :key="product.id" class="tw-p-4 tw-border-s tw-border-gray-100">
                            <button
                                v-if="product.type !== 'variable'"
                                type="button"
                                :disabled="!product.stock?.in_stock || cart.mutating"
                                class="tw-w-full tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold disabled:tw-opacity-50"
                                @click="cart.add({ productId: product.id, qty: 1 })"
                            >
                                {{ t('Add to Cart') }}
                            </button>
                            <Link
                                v-else
                                :href="product.url"
                                class="tw-block tw-w-full tw-py-2 tw-text-center tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold"
                            >
                                {{ t('Select Options') }}
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
