<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Autoplay } from 'swiper/modules';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const brands = computed(() => props.data?.brands || []);

const breakpoints = {
    0: { slidesPerView: 2, spaceBetween: 12 },
    640: { slidesPerView: 4, spaceBetween: 16 },
    1024: { slidesPerView: 6, spaceBetween: 18 },
};
</script>

<template>
    <section v-if="brands.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-mb-4">
            {{ title || t('Popular Brands') }}
        </h2>

        <Swiper
            :modules="[Autoplay]"
            :breakpoints="breakpoints"
            :autoplay="{ delay: 3500, disableOnInteraction: false }"
        >
            <SwiperSlide v-for="brand in brands" :key="brand.id">
                <Link
                    :href="route('search.products', { brands: brand.slug })"
                    class="tw-h-24 tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 tw-flex tw-items-center tw-justify-center hover:tw-border-[#fcca19] tw-transition"
                >
                    <img
                        v-if="brand.logo_url"
                        :src="brand.logo_url"
                        :alt="brand.name"
                        loading="lazy"
                        class="tw-max-h-14 tw-max-w-full tw-object-contain"
                    />
                    <span v-else class="tw-text-xs tw-font-semibold tw-text-gray-700">
                        {{ brand.name }}
                    </span>
                </Link>
            </SwiperSlide>
        </Swiper>
    </section>
</template>
