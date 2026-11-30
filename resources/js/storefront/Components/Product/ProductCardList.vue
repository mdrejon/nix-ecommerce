<script setup>
import ProductCard from './ProductCard.vue';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <ProductCard :product="product" variant="list" />
</template>
