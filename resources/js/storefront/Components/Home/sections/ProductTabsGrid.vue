<script setup>
import { computed, ref, watch } from 'vue';
import ProductCard from '@storefront/Components/Product/ProductCard.vue';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const tabs = computed(() => props.data?.tabs || []);
const activeIndex = ref(0);

watch(
    tabs,
    () => {
        activeIndex.value = 0;
    },
    { immediate: true },
);

const activeProducts = computed(() => tabs.value[activeIndex.value]?.products || []);
const gridClass = computed(() => {
    const cols = Number(props.settings?.columns || 5);
    if (cols <= 4) {
        return 'tw-grid-cols-2 sm:tw-grid-cols-3 lg:tw-grid-cols-4';
    }
    return 'tw-grid-cols-2 sm:tw-grid-cols-3 lg:tw-grid-cols-4 xl:tw-grid-cols-5';
});
</script>

<template>
    <section v-if="tabs.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-mb-4 tw-border-b tw-border-gray-200 tw-pb-3">
            <h2 v-if="title" class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900">
                {{ title }}
            </h2>

            <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
                <button
                    v-for="(tab, idx) in tabs"
                    :key="idx"
                    type="button"
                    class="tw-px-3.5 tw-py-1.5 tw-rounded-full tw-text-xs tw-font-semibold tw-transition"
                    :class="
                        activeIndex === idx
                            ? 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-950'
                            : 'tw-bg-gray-100 tw-text-gray-600 hover:tw-bg-gray-200'
                    "
                    @click="activeIndex = idx"
                >
                    {{ tab.label }}
                </button>
            </div>
        </div>

        <div class="tw-grid tw-gap-4" :class="gridClass">
            <ProductCard v-for="product in activeProducts" :key="product.id" :product="product" />
        </div>
    </section>
</template>
