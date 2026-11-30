<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const modules = [Navigation, Pagination, Autoplay];
const slides = computed(() => props.data?.slides || []);

function isExternal(url) {
    return /^https?:\/\//i.test(url || '');
}
</script>

<template>
    <section v-if="slides.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-pt-4">
        <div class="tw-rounded-lg tw-overflow-hidden tw-bg-gray-100 tw-relative">
            <Swiper
                :modules="modules"
                :slides-per-view="1"
                :loop="slides.length > 1"
                :navigation="slides.length > 1"
                :pagination="{ clickable: true }"
                :autoplay="slides.length > 1 ? { delay: 5000, disableOnInteraction: false } : false"
            >
                <SwiperSlide v-for="slide in slides" :key="slide.id">
                    <div class="tw-relative tw-w-full tw-min-h-[220px] sm:tw-min-h-[340px] lg:tw-min-h-[420px]">
                        <picture>
                            <source
                                v-if="slide.mobile_image_url"
                                media="(max-width: 639px)"
                                :srcset="slide.mobile_image_url"
                            />
                            <img
                                :src="slide.image_url || slide.mobile_image_url || '/themes/storefront/assets/img/placeholder.png'"
                                :alt="slide.title || 'Banner'"
                                class="tw-w-full tw-h-[220px] sm:tw-h-[340px] lg:tw-h-[420px] tw-object-cover"
                            />
                        </picture>

                        <div
                            v-if="slide.title || slide.sub_title || slide.description || slide.button_link"
                            class="tw-absolute tw-inset-0 tw-bg-gradient-to-r tw-from-black/55 tw-via-black/25 tw-to-transparent tw-flex tw-items-center"
                        >
                            <div class="tw-px-6 sm:tw-px-12 tw-max-w-xl tw-text-white tw-space-y-2.5">
                                <p v-if="slide.sub_title" class="tw-text-xs sm:tw-text-sm tw-font-semibold tw-uppercase tw-tracking-wider tw-text-[#fcca19]">
                                    {{ slide.sub_title }}
                                </p>
                                <h2 v-if="slide.title" class="tw-text-xl sm:tw-text-3xl lg:tw-text-4xl tw-font-bold tw-leading-tight">
                                    {{ slide.title }}
                                </h2>
                                <p v-if="slide.description" class="tw-text-xs sm:tw-text-sm tw-text-gray-100 tw-line-clamp-3">
                                    {{ slide.description }}
                                </p>
                                <div v-if="slide.button_link" class="tw-pt-1">
                                    <a
                                        v-if="slide.open_in_new_window || isExternal(slide.button_link)"
                                        :href="slide.button_link"
                                        :target="slide.open_in_new_window ? '_blank' : '_self'"
                                        rel="noopener noreferrer"
                                        class="tw-inline-block tw-px-5 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs sm:tw-text-sm tw-font-bold hover:tw-brightness-95"
                                    >
                                        {{ slide.button_title || 'Shop Now' }}
                                    </a>
                                    <Link
                                        v-else
                                        :href="slide.button_link"
                                        class="tw-inline-block tw-px-5 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs sm:tw-text-sm tw-font-bold hover:tw-brightness-95"
                                    >
                                        {{ slide.button_title || 'Shop Now' }}
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </SwiperSlide>
            </Swiper>
        </div>
    </section>
</template>
