<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import ProductCard from '@storefront/Components/Product/ProductCard.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';

const props = defineProps({
    items: { type: Object, required: true },
});

const { t } = useTrans();
const products = computed(() => props.items?.data || []);
</script>

<template>
    <Head :title="t('My Wishlist')" />

    <div class="tw-space-y-4">
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Saved Wishlist') }}</h1>
        </div>

        <div v-if="products.length === 0" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-12 tw-text-center tw-space-y-3">
            <p class="tw-text-sm tw-text-gray-500">{{ t('Your wishlist is empty.') }}</p>
            <Link
                :href="route('search.products')"
                class="tw-inline-block tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
            >
                {{ t('Browse Catalog') }}
            </Link>
        </div>

        <div v-else class="tw-grid tw-grid-cols-2 sm:tw-grid-cols-3 lg:tw-grid-cols-4 tw-gap-4">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>

        <Pagination :paginator="items" />
    </div>
</template>
