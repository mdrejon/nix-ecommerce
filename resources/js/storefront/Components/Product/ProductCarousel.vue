<script setup>
import { Link } from '@inertiajs/vue3';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Navigation, Autoplay } from 'swiper/modules';
import { useTrans } from '@shared/composables/useTrans';
import ProductCard from './ProductCard.vue';

defineProps({
    products: { type: Array, default: () => [] },
    title: { type: String, default: '' },
    viewAllUrl: { type: String, default: '' },
    autoplay: { type: Boolean, default: false },
});

const { t } = useTrans();
const modules = [Navigation, Autoplay];

const breakpoints = {
    0: { slidesPerView: 2, spaceBetween: 12 },
    640: { slidesPerView: 3, spaceBetween: 16 },
    1024: { slidesPerView: 4, spaceBetween: 18 },
    1280: { slidesPerView: 5, spaceBetween: 20 },
    1600: { slidesPerView: 6, spaceBetween: 20 },
};
</script>

<template>
    <section v-if="products.length">
        <div v-if="title || viewAllUrl" class="tw-flex tw-items-center tw-justify-between tw-mb-4">
            <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900">{{ title }}</h2>
            <Link
                v-if="viewAllUrl"
                :href="viewAllUrl"
                class="tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-950 tw-inline-flex tw-items-center tw-gap-1"
            >
                <span>{{ t('View All') }}</span>
                <i class="fas fa-arrow-right tw-text-[10px] rtl:tw-rotate-180" />
            </Link>
        </div>

        <Swiper
            :modules="modules"
            :breakpoints="breakpoints"
            :navigation="true"
            :autoplay="autoplay ? { delay: 4500, pauseOnMouseEnter: true } : false"
            class="nix-product-carousel"
        >
            <SwiperSlide v-for="product in products" :key="product.id">
                <ProductCard :product="product" />
            </SwiperSlide>
        </Swiper>
    </section>
</template>
