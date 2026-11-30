<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const categories = computed(() => props.data?.categories || []);
const columnsClass = computed(() => {
    const cols = Number(props.settings?.columns || 6);
    if (cols <= 4) {
        return 'tw-grid-cols-2 sm:tw-grid-cols-4';
    }
    return 'tw-grid-cols-2 sm:tw-grid-cols-3 md:tw-grid-cols-4 lg:tw-grid-cols-6';
});
</script>

<template>
    <section v-if="categories.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <div class="tw-flex tw-items-center tw-justify-between tw-mb-4">
            <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900">
                {{ title || t('Shop by Category') }}
            </h2>
            <Link
                :href="route('categories.index')"
                class="tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-950 tw-inline-flex tw-items-center tw-gap-1"
            >
                <span>{{ t('All Categories') }}</span>
                <i class="fas fa-arrow-right tw-text-[10px] rtl:tw-rotate-180" />
            </Link>
        </div>

        <div class="tw-grid tw-gap-3 sm:tw-gap-4" :class="columnsClass">
            <Link
                v-for="cat in categories"
                :key="cat.id"
                :href="route('search.products', { categories: cat.slug })"
                class="tw-group tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 tw-flex tw-flex-col tw-items-center tw-text-center tw-gap-3 hover:tw-border-[#fcca19] hover:tw-shadow-sm tw-transition"
            >
                <div class="tw-w-16 tw-h-16 tw-rounded-full tw-bg-gray-50 tw-overflow-hidden tw-flex tw-items-center tw-justify-center">
                    <img
                        v-if="cat.image_url"
                        :src="cat.image_url"
                        :alt="cat.name"
                        loading="lazy"
                        class="tw-w-full tw-h-full tw-object-contain tw-p-2 group-hover:tw-scale-110 tw-transition-transform"
                    />
                    <i v-else class="fas fa-th-large tw-text-xl tw-text-gray-400" />
                </div>
                <span class="tw-text-xs sm:tw-text-sm tw-font-semibold tw-text-gray-800 tw-line-clamp-2">
                    {{ cat.name }}
                </span>
            </Link>
        </div>
    </section>
</template>
