<script setup>
import { computed } from 'vue';
import ProductCarousel from '@storefront/Components/Product/ProductCarousel.vue';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const products = computed(() => props.data?.products || []);
</script>

<template>
    <section v-if="products.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <ProductCarousel
            :title="title"
            :products="products"
            :view-all-url="route('search.products')"
        />
    </section>
</template>
