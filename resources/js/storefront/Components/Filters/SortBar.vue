<script setup>
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    total: { type: Number, default: 0 },
    sortBy: { type: String, default: 'latest' },
    perPage: { type: Number, default: 20 },
    viewMode: { type: String, default: 'grid' },
});

const emit = defineEmits(['update:sortBy', 'update:perPage', 'update:viewMode', 'open-mobile-filters']);
const { t } = useTrans();
</script>

<template>
    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-px-4 tw-py-3 tw-mb-4 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
        <div class="tw-flex tw-items-center tw-gap-3">
            <button
                type="button"
                class="lg:tw-hidden tw-inline-flex tw-items-center tw-gap-1.5 tw-px-3 tw-py-1.5 tw-rounded tw-border tw-border-gray-300 tw-text-xs tw-font-semibold tw-text-gray-800"
                @click="emit('open-mobile-filters')"
            >
                <i class="fas fa-sliders-h" />
                <span>{{ t('Filters') }}</span>
            </button>

            <span class="tw-text-xs tw-text-gray-600">
                <strong class="tw-text-gray-900">{{ total }}</strong> {{ t('products found') }}
            </span>
        </div>

        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-text-xs">
            <div class="tw-flex tw-items-center tw-gap-1.5">
                <label class="tw-text-gray-500">{{ t('Sort') }}:</label>
                <select
                    :value="sortBy"
                    class="tw-h-8 tw-py-0 tw-ps-2 tw-pe-8 tw-w-auto tw-leading-8 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white focus:tw-outline-none"
                    @change="emit('update:sortBy', $event.target.value)"
                >
                    <option value="latest">{{ t('Newest') }}</option>
                    <option value="popular">{{ t('Most Popular') }}</option>
                    <option value="top_rated">{{ t('Top Rated') }}</option>
                    <option value="price_asc">{{ t('Price: Low to High') }}</option>
                    <option value="price_desc">{{ t('Price: High to Low') }}</option>
                </select>
            </div>

            <div class="tw-hidden sm:tw-flex tw-items-center tw-gap-1.5">
                <label class="tw-text-gray-500">{{ t('Show') }}:</label>
                <select
                    :value="perPage"
                    class="tw-h-8 tw-py-0 tw-ps-2 tw-pe-8 tw-w-auto tw-leading-8 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white focus:tw-outline-none"
                    @change="emit('update:perPage', Number($event.target.value))"
                >
                    <option :value="12">12</option>
                    <option :value="20">20</option>
                    <option :value="24">24</option>
                    <option :value="36">36</option>
                    <option :value="48">48</option>
                </select>
            </div>

            <div class="tw-inline-flex tw-border tw-border-gray-300 tw-rounded tw-overflow-hidden">
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-flex tw-items-center tw-justify-center"
                    :class="viewMode === 'grid' ? 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-950' : 'tw-bg-white tw-text-gray-500'"
                    :aria-label="t('Grid view')"
                    @click="emit('update:viewMode', 'grid')"
                >
                    <i class="fas fa-th" />
                </button>
                <button
                    type="button"
                    class="tw-w-8 tw-h-8 tw-flex tw-items-center tw-justify-center"
                    :class="viewMode === 'list' ? 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-950' : 'tw-bg-white tw-text-gray-500'"
                    :aria-label="t('List view')"
                    @click="emit('update:viewMode', 'list')"
                >
                    <i class="fas fa-list" />
                </button>
            </div>
        </div>
    </div>
</template>
