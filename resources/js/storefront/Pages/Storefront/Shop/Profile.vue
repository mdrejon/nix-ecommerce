<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Rating from '@storefront/Components/Product/Rating.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

defineProps({
    vendor: { type: Object, required: true },
});

const { t } = useTrans();
</script>

<template>
    <SeoHead :title="`${vendor.name} — ${t('Profile')}`" :description="vendor.short_description || vendor.description || ''" :image="vendor.logo_url || ''" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: vendor.name, url: vendor.url }, { label: t('Profile') }]" />

        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-overflow-hidden">
            <div class="tw-h-40 sm:tw-h-52 tw-bg-gray-900">
                <img v-if="vendor.cover_url" :src="vendor.cover_url" :alt="vendor.name" class="tw-w-full tw-h-full tw-object-cover" />
            </div>

            <div class="tw-p-6 tw-space-y-6">
                <div class="tw-flex flex-col sm:tw-flex-row sm:tw-items-center tw-justify-between tw-gap-4">
                    <div class="tw-flex tw-items-center tw-gap-4">
                        <div class="tw-w-16 tw-h-16 tw-rounded-full tw-bg-gray-100 tw-border tw-border-gray-200 tw-overflow-hidden tw-flex tw-items-center tw-justify-center tw-shrink-0">
                            <img v-if="vendor.logo_url" :src="vendor.logo_url" :alt="vendor.name" class="tw-w-full tw-h-full tw-object-cover" />
                            <i v-else class="fas fa-store tw-text-xl tw-text-gray-400" />
                        </div>
                        <div>
                            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ vendor.name }}</h1>
                            <Rating :rating="vendor.rating_avg" :count="vendor.rating_count" />
                        </div>
                    </div>

                    <Link
                        :href="vendor.url"
                        class="tw-px-5 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                    >
                        {{ t('Visit Storefront') }}
                    </Link>
                </div>

                <div v-if="vendor.description" class="tw-text-sm tw-text-gray-700 tw-leading-relaxed" v-html="vendor.description" />

                <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 tw-gap-4 tw-pt-4 tw-border-t tw-border-gray-100 tw-text-xs">
                    <div class="tw-space-y-2">
                        <p v-if="vendor.address">
                            <strong class="tw-text-gray-700">{{ t('Address') }}:</strong>
                            <span class="tw-text-gray-600 tw-ms-1">{{ vendor.address }}</span>
                        </p>
                        <p v-if="vendor.city_name || vendor.country_name">
                            <strong class="tw-text-gray-700">{{ t('Location') }}:</strong>
                            <span class="tw-text-gray-600 tw-ms-1">{{ [vendor.city_name, vendor.state_name, vendor.country_name].filter(Boolean).join(', ') }}</span>
                        </p>
                    </div>
                    <div class="tw-space-y-2">
                        <p v-if="vendor.phone">
                            <strong class="tw-text-gray-700">{{ t('Phone') }}:</strong>
                            <span class="tw-text-gray-600 tw-ms-1">{{ vendor.phone }}</span>
                        </p>
                        <p v-if="vendor.website">
                            <strong class="tw-text-gray-700">{{ t('Website') }}:</strong>
                            <a :href="vendor.website" target="_blank" rel="noopener noreferrer" class="tw-text-amber-700 hover:tw-underline tw-ms-1">
                                {{ vendor.website }}
                            </a>
                        </p>
                        <p v-if="vendor.joined_at">
                            <strong class="tw-text-gray-700">{{ t('Member Since') }}:</strong>
                            <span class="tw-text-gray-600 tw-ms-1">{{ formatDate(vendor.joined_at) }}</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
