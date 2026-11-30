<script setup>
import { ref } from 'vue';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Countdown from '@storefront/Components/UI/Countdown.vue';
import Drawer from '@storefront/Components/UI/Drawer.vue';
import Modal from '@storefront/Components/UI/Modal.vue';
import Skeleton from '@storefront/Components/UI/Skeleton.vue';
import Tabs from '@storefront/Components/UI/Tabs.vue';
import ProductCard from '@storefront/Components/Product/ProductCard.vue';
import ProductCarousel from '@storefront/Components/Product/ProductCarousel.vue';
import ProductGallery from '@storefront/Components/Product/ProductGallery.vue';
import VariationSelector from '@storefront/Components/Product/VariationSelector.vue';
import QuantityInput from '@storefront/Components/Product/QuantityInput.vue';

const activeTab = ref('desc');
const showModal = ref(false);
const showDrawer = ref(false);
const qty = ref(1);
const selectedVariation = ref(null);

const sampleProduct = {
    id: 1,
    name: 'Ergonomic Gaming Chair & Desk Setup',
    slug: 'ergonomic-gaming-chair',
    url: '#',
    thumb_url: '/themes/storefront/assets/img/placeholder.png',
    regular_price: 2500,
    sale_price: 1990,
    effective_price: 1990,
    rating_avg: 4.5,
    rating_count: 18,
    in_stock: true,
    is_variable: false,
    badges: [{ type: 'sale', label: '-20%' }],
};

const sampleMatrix = {
    attributes: [
        {
            id: 1,
            name: 'Color',
            type: 'color',
            values: [
                { id: 10, label: 'Black', color: '#111827' },
                { id: 11, label: 'Gold', color: '#fcca19' },
            ],
        },
        {
            id: 2,
            name: 'Size',
            type: 'select',
            values: [
                { id: 20, label: 'M' },
                { id: 21, label: 'L' },
            ],
        },
    ],
    variations: [
        { id: 101, values: { 1: 10, 2: 20 }, in_stock: true, stock_qty: 5, price: 2000, effective_price: 1800 },
        { id: 102, values: { 1: 11, 2: 21 }, in_stock: true, stock_qty: 3, price: 2100, effective_price: 2100 },
    ],
};
</script>

<template>
    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 tw-py-8 tw-space-y-8">
        <Breadcrumb :items="[{ label: 'Home', url: '/' }, { label: 'UI Kit' }]" />

        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-4">
            <Countdown :target-date="new Date(Date.now() + 86400000 * 2)" />
            <QuantityInput v-model="qty" :min="1" :max="10" />
            <button type="button" class="tw-px-4 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-xs tw-font-bold" @click="showModal = true">
                Open Modal
            </button>
            <button type="button" class="tw-px-4 tw-py-2 tw-rounded tw-border tw-border-gray-300 tw-text-xs tw-font-bold" @click="showDrawer = true">
                Open Drawer
            </button>
        </div>

        <ProductCarousel title="Sample Carousel" :products="[sampleProduct, sampleProduct, sampleProduct, sampleProduct]" />

        <ProductCard :product="sampleProduct" variant="list" />

        <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 tw-gap-6">
            <ProductGallery :gallery="[{ id: 1, url: sampleProduct.thumb_url }]" :product-name="sampleProduct.name" />
            <VariationSelector v-model="selectedVariation" :matrix="sampleMatrix" />
        </div>

        <Tabs v-model="activeTab" :tabs="[{ key: 'desc', label: 'Description' }, { key: 'reviews', label: 'Reviews', count: 12 }]">
            <p class="tw-text-sm tw-text-gray-600">Active tab: {{ activeTab }}</p>
        </Tabs>

        <Skeleton :count="4" />

        <Modal v-model:show="showModal" title="Sample Modal">
            <p class="tw-text-sm">Modal content preview</p>
        </Modal>

        <Drawer v-model:show="showDrawer" title="Sample Drawer">
            <p class="tw-text-sm">Drawer content preview</p>
        </Drawer>
    </div>
</template>
