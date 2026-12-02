<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const modules = [Navigation, Pagination, Autoplay];
const slides = computed(() => props.data?.slides || []);
const placeholder = '/themes/storefront/assets/img/placeholder.svg';

function isExternal(url) {
    return /^https?:\/\//i.test(url || '');
}

function hasText(slide) {
    return Boolean(slide.title || slide.sub_title || slide.description);
}

/** A slide whose artwork carries its own text is a plain clickable banner. */
function isBannerLink(slide) {
    return Boolean(slide.button_link) && !hasText(slide);
}
</script>

<template>
    <section v-if="slides.length" class="store-container tw-pt-4">
        <div class="tw-rounded-xl tw-overflow-hidden tw-bg-gray-100 tw-relative">
            <Swiper
                class="nix-hero-slider"
                :modules="modules"
                :slides-per-view="1"
                :loop="slides.length > 1"
                :navigation="slides.length > 1"
                :pagination="{ clickable: true }"
                :autoplay="slides.length > 1 ? { delay: 5000, disableOnInteraction: false } : false"
            >
                <SwiperSlide v-for="(slide, index) in slides" :key="slide.id">
                    <component
                        :is="isBannerLink(slide) ? (slide.open_in_new_window || isExternal(slide.button_link) ? 'a' : Link) : 'div'"
                        :href="isBannerLink(slide) ? slide.button_link : undefined"
                        :target="isBannerLink(slide) && slide.open_in_new_window ? '_blank' : undefined"
                        class="tw-relative tw-block tw-w-full tw-h-[200px] sm:tw-h-[320px] lg:tw-h-[420px] xl:tw-h-[480px] 2xl:tw-h-[540px]"
                    >
                        <picture>
                            <source
                                v-if="slide.mobile_image_url"
                                media="(max-width: 639px)"
                                :srcset="slide.mobile_image_url"
                            />
                            <img
                                :src="slide.image_url || slide.mobile_image_url || placeholder"
                                :alt="slide.title || title || t('Banner')"
                                :loading="index === 0 ? 'eager' : 'lazy'"
                                :fetchpriority="index === 0 ? 'high' : 'auto'"
                                class="tw-w-full tw-h-full tw-object-cover tw-object-right"
                            />
                        </picture>

                        <div
                            v-if="hasText(slide)"
                            class="tw-absolute tw-inset-0 tw-bg-gradient-to-r tw-from-black/60 tw-via-black/25 tw-to-transparent tw-flex tw-items-center"
                        >
                            <div class="tw-px-5 sm:tw-px-12 lg:tw-px-16 tw-max-w-[75%] sm:tw-max-w-xl tw-text-white tw-space-y-2 sm:tw-space-y-3">
                                <p v-if="slide.sub_title" class="tw-text-[11px] sm:tw-text-sm tw-font-semibold tw-uppercase tw-tracking-wider tw-text-[#fcca19]">
                                    {{ slide.sub_title }}
                                </p>
                                <h2 v-if="slide.title" class="tw-text-xl sm:tw-text-3xl lg:tw-text-5xl tw-font-bold tw-leading-tight">
                                    {{ slide.title }}
                                </h2>
                                <p v-if="slide.description" class="tw-hidden sm:tw-block tw-text-sm lg:tw-text-base tw-text-gray-100 tw-line-clamp-3">
                                    {{ slide.description }}
                                </p>
                                <div v-if="slide.button_link" class="tw-pt-1">
                                    <a
                                        v-if="slide.open_in_new_window || isExternal(slide.button_link)"
                                        :href="slide.button_link"
                                        :target="slide.open_in_new_window ? '_blank' : '_self'"
                                        rel="noopener noreferrer"
                                        class="tw-inline-block tw-px-4 sm:tw-px-6 tw-py-2 sm:tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs sm:tw-text-sm tw-font-bold hover:tw-brightness-95"
                                    >
                                        {{ slide.button_title || t('Shop Now') }}
                                    </a>
                                    <Link
                                        v-else
                                        :href="slide.button_link"
                                        class="tw-inline-block tw-px-4 sm:tw-px-6 tw-py-2 sm:tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs sm:tw-text-sm tw-font-bold hover:tw-brightness-95"
                                    >
                                        {{ slide.button_title || t('Shop Now') }}
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </component>
                </SwiperSlide>
            </Swiper>
        </div>
    </section>
</template>
