<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Pagination from '@storefront/Components/UI/Pagination.vue';

const props = defineProps({
    downloads: { type: Object, required: true },
});

const { t } = useTrans();
const rows = computed(() => props.downloads?.data || []);
</script>

<template>
    <Head :title="t('My Downloads')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
        <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Digital Downloads') }}</h1>
        </div>

        <div v-if="rows.length === 0" class="tw-p-12 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No downloadable files available.') }}
        </div>

        <div v-else class="tw-divide-y tw-divide-gray-100">
            <div v-for="item in rows" :key="item.id" class="tw-p-5 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-text-xs">
                <div class="tw-space-y-0.5">
                    <p class="tw-font-bold tw-text-gray-900">{{ item.file_name || item.product_name }}</p>
                    <p class="tw-text-gray-500">
                        {{ item.product_name }} &bull; {{ t('Order') }} #{{ item.order_number }}
                    </p>
                    <p class="tw-text-[11px] tw-text-gray-400">
                        <span v-if="item.downloads_remaining !== null">{{ t('Remaining') }}: {{ item.downloads_remaining }}</span>
                        <span v-if="item.expires_at" class="tw-ms-2">{{ t('Expires') }}: {{ formatDate(item.expires_at) }}</span>
                    </p>
                </div>

                <a
                    v-if="item.can_download"
                    :href="item.download_url"
                    class="tw-px-4 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold tw-inline-flex tw-items-center tw-gap-1.5"
                >
                    <i class="fas fa-download" />
                    <span>{{ t('Download') }}</span>
                </a>
                <span v-else class="tw-px-3 tw-py-1 tw-rounded tw-bg-gray-100 tw-text-gray-500">
                    {{ t('Unavailable') }}
                </span>
            </div>
        </div>

        <div class="tw-p-4">
            <Pagination :paginator="downloads" />
        </div>
    </div>
</template>
