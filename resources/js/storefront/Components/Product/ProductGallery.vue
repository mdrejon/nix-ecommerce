<script setup>
import { computed, ref, watch } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import ImageZoom from './ImageZoom.vue';

const props = defineProps({
    gallery: { type: Array, default: () => [] },
    activeImageUrl: { type: String, default: null },
    productName: { type: String, default: '' },
    videoUrl: { type: String, default: null },
});

const { t } = useTrans();

const selectedIndex = ref(0);
const showVideo = ref(false);

const items = computed(() => {
    if (props.gallery.length > 0) {
        return props.gallery;
    }
    return [{ id: 'fallback', url: '/themes/storefront/assets/img/placeholder.png', alt: props.productName }];
});

const currentUrl = computed(() => {
    if (props.activeImageUrl) {
        return props.activeImageUrl;
    }
    return items.value[selectedIndex.value]?.url || items.value[0]?.url;
});

watch(
    () => props.gallery,
    () => {
        selectedIndex.value = 0;
        showVideo.value = false;
    },
);

watch(
    () => props.activeImageUrl,
    (next) => {
        if (!next) {
            return;
        }
        const idx = items.value.findIndex((item) => item.url === next);
        if (idx >= 0) {
            selectedIndex.value = idx;
        }
        showVideo.value = false;
    },
);
</script>

<template>
    <div class="tw-space-y-3">
        <div class="tw-aspect-square tw-rounded-lg tw-border tw-border-gray-200 tw-overflow-hidden tw-bg-white">
            <iframe
                v-if="showVideo && videoUrl"
                :src="videoUrl"
                class="tw-w-full tw-h-full"
                allowfullscreen
            />
            <ImageZoom v-else :src="currentUrl" :alt="productName" />
        </div>

        <div v-if="items.length > 1 || videoUrl" class="tw-flex tw-items-center tw-gap-2 tw-overflow-x-auto tw-pb-1">
            <button
                v-for="(media, idx) in items"
                :key="media.id || idx"
                type="button"
                class="tw-w-16 tw-h-16 tw-rounded-md tw-border-2 tw-overflow-hidden tw-shrink-0 tw-bg-gray-50"
                :class="
                    !showVideo && selectedIndex === idx && !activeImageUrl
                        ? 'tw-border-[#fcca19]'
                        : 'tw-border-gray-200 hover:tw-border-gray-400'
                "
                @click="
                    selectedIndex = idx;
                    showVideo = false;
                "
            >
                <img :src="media.url" :alt="media.alt || productName" class="tw-w-full tw-h-full tw-object-cover" />
            </button>

            <button
                v-if="videoUrl"
                type="button"
                class="tw-w-16 tw-h-16 tw-rounded-md tw-border-2 tw-flex tw-flex-col tw-items-center tw-justify-center tw-text-xs tw-shrink-0"
                :class="showVideo ? 'tw-border-[#fcca19] tw-bg-[#fcca19]/10' : 'tw-border-gray-200 tw-bg-gray-50'"
                :aria-label="t('Play product video')"
                @click="showVideo = true"
            >
                <i class="fas fa-play-circle tw-text-lg tw-text-gray-700" />
            </button>
        </div>
    </div>
</template>
