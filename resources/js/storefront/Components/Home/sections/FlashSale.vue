<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import Countdown from '@storefront/Components/UI/Countdown.vue';
import ProductCarousel from '@storefront/Components/Product/ProductCarousel.vue';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const products = computed(() => props.data?.products || []);
const endsAt = computed(() => props.settings?.ends_at || null);
</script>

<template>
    <section v-if="products.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 sm:tw-p-5">
            <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-mb-4 tw-pb-3 tw-border-b tw-border-gray-100">
                <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-4">
                    <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-flex tw-items-center tw-gap-2">
                        <i class="fas fa-bolt tw-text-[#e0a800]" />
                        <span>{{ title || t('Flash Sale') }}</span>
                    </h2>
                    <Countdown v-if="endsAt" :target-date="endsAt" compact />
                </div>

                <Link
                    :href="route('search.products')"
                    class="tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-950"
                >
                    {{ t('View All') }}
                </Link>
            </div>

            <ProductCarousel :products="products" />
        </div>
    </section>
</template>
