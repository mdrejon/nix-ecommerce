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
    <section v-if="products.length" class="store-container tw-py-6">
        <ProductCarousel
            :title="title"
            :products="products"
            :view-all-url="route('search.products')"
        />
    </section>
</template>
