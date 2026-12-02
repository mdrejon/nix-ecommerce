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
    1536: { slidesPerView: 8, spaceBetween: 20 },
};
</script>

<template>
    <section v-if="brands.length" class="store-container tw-py-6">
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
                    <span v-else class="tw-flex tw-items-center tw-gap-2.5 tw-min-w-0">
                        <span class="tw-w-10 tw-h-10 tw-shrink-0 tw-rounded-full tw-bg-[#fcca19]/20 tw-text-gray-900 tw-font-extrabold tw-text-sm tw-flex tw-items-center tw-justify-center">
                            {{ brand.name.slice(0, 2).toUpperCase() }}
                        </span>
                        <span class="tw-text-sm tw-font-bold tw-text-gray-800 tw-truncate">{{ brand.name }}</span>
                    </span>
                </Link>
            </SwiperSlide>
        </Swiper>
    </section>
</template>
