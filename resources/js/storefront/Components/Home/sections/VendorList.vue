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
const vendors = computed(() => props.data?.vendors || []);
</script>

<template>
    <section v-if="vendors.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-mb-4">
            {{ title || t('Featured Stores') }}
        </h2>

        <div class="tw-grid tw-grid-cols-2 sm:tw-grid-cols-4 lg:tw-grid-cols-4 tw-gap-4">
            <Link
                v-for="vendor in vendors"
                :key="vendor.id"
                :href="route('shop.show', vendor.slug)"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 tw-flex tw-items-center tw-gap-3 hover:tw-border-[#fcca19] hover:tw-shadow-sm tw-transition"
            >
                <div class="tw-w-12 tw-h-12 tw-rounded-full tw-bg-gray-100 tw-overflow-hidden tw-flex tw-items-center tw-justify-center tw-shrink-0">
                    <img
                        v-if="vendor.logo_url"
                        :src="vendor.logo_url"
                        :alt="vendor.name"
                        loading="lazy"
                        class="tw-w-full tw-h-full tw-object-cover"
                    />
                    <i v-else class="fas fa-store tw-text-gray-400" />
                </div>
                <span class="tw-text-sm tw-font-semibold tw-text-gray-900 tw-truncate">
                    {{ vendor.name }}
                </span>
            </Link>
        </div>
    </section>
</template>
