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
const items = computed(() => (props.data?.items || []).filter((item) => item.image_url));
const columns = computed(() => Number(props.settings?.columns || items.value.length || 2));
const gridClass = computed(() => {
    if (columns.value === 1) {
        return 'tw-grid-cols-1';
    }
    if (columns.value === 3) {
        return 'tw-grid-cols-1 sm:tw-grid-cols-2 lg:tw-grid-cols-3';
    }
    return 'tw-grid-cols-1 md:tw-grid-cols-2';
});
const heightClass = computed(() =>
    columns.value === 1 ? 'tw-h-40 sm:tw-h-56 lg:tw-h-72' : 'tw-h-40 sm:tw-h-48 lg:tw-h-56 2xl:tw-h-64',
);

function isExternal(url) {
    return /^https?:\/\//i.test(url || '');
}

function linkComponent(item) {
    if (!item.link) {
        return 'div';
    }
    return isExternal(item.link) ? 'a' : Link;
}
</script>

<template>
    <section v-if="items.length" class="store-container tw-py-6">
        <h2 v-if="title" class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-mb-4">
            {{ title }}
        </h2>

        <div class="tw-grid tw-gap-4" :class="gridClass">
            <component
                :is="linkComponent(item)"
                v-for="(item, idx) in items"
                :key="idx"
                :href="item.link || undefined"
                :target="isExternal(item.link) ? '_blank' : undefined"
                :rel="isExternal(item.link) ? 'noopener noreferrer' : undefined"
                class="tw-group tw-relative tw-block tw-rounded-xl tw-overflow-hidden tw-bg-gray-100"
                :class="heightClass"
            >
                <img
                    :src="item.image_url"
                    :alt="item.title || t('Banner')"
                    loading="lazy"
                    decoding="async"
                    class="tw-absolute tw-inset-0 tw-w-full tw-h-full tw-object-cover tw-object-right group-hover:tw-scale-105 tw-transition-transform tw-duration-500"
                />
                <div
                    v-if="item.title || item.subtitle"
                    class="tw-relative tw-h-full tw-flex tw-items-center tw-bg-gradient-to-r tw-from-white/80 tw-via-white/30 tw-to-transparent"
                >
                    <div class="tw-px-5 sm:tw-px-8 tw-max-w-[70%] tw-space-y-1.5 sm:tw-space-y-2">
                        <p v-if="item.subtitle" class="tw-text-[11px] sm:tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-red-500">
                            {{ item.subtitle }}
                        </p>
                        <p v-if="item.title" class="tw-text-lg sm:tw-text-2xl tw-font-bold tw-leading-tight tw-text-gray-900">
                            {{ item.title }}
                        </p>
                        <span
                            v-if="item.link"
                            class="tw-inline-flex tw-items-center tw-gap-1.5 tw-text-xs sm:tw-text-sm tw-font-bold tw-text-gray-900 tw-border-b-2 tw-border-[#fcca19] tw-pb-0.5"
                        >
                            {{ item.button || t('Shop Now') }}
                            <i class="fas fa-arrow-right tw-text-[10px] rtl:tw-rotate-180" />
                        </span>
                    </div>
                </div>
            </component>
        </div>
    </section>
</template>
