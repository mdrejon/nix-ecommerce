<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const items = computed(() => {
    const raw = props.data?.items?.length ? props.data.items : props.settings?.items || [];
    return Array.isArray(raw) ? raw : [];
});
</script>

<template>
    <section v-if="items.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <div class="tw-grid tw-grid-cols-2 lg:tw-grid-cols-4 tw-gap-4 tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 sm:tw-p-5">
            <div v-for="(item, idx) in items" :key="idx" class="tw-flex tw-items-center tw-gap-3">
                <span class="tw-w-10 tw-h-10 tw-rounded-full primary-bg-color tw-bg-[#fcca19]/20 tw-text-gray-900 tw-flex tw-items-center tw-justify-center tw-shrink-0">
                    <i :class="item.icon || 'fas fa-check-circle'" />
                </span>
                <div class="tw-min-w-0">
                    <h4 class="tw-text-xs sm:tw-text-sm tw-font-bold tw-text-gray-900 tw-truncate">
                        {{ item.title }}
                    </h4>
                    <p v-if="item.subtitle || item.description" class="tw-text-[11px] tw-text-gray-500 tw-truncate">
                        {{ item.subtitle || item.description }}
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
