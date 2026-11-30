<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import StatusPill from '@storefront/Components/UI/StatusPill.vue';

const props = defineProps({
    items: { type: Object, required: true },
});

const { t } = useTrans();
const rows = computed(() => props.items?.data || []);
</script>

<template>
    <Head :title="t('My Quote Requests')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
        <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('My Quote Requests') }}</h1>
            <p class="tw-text-xs tw-text-gray-500 tw-mt-1">
                {{ t('Need a bulk price? Use the "Request a Quote" button on any product page.') }}
            </p>
        </div>

        <div v-if="!rows.length" class="tw-p-10 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('You have not requested any quotes yet.') }}
            <div class="tw-mt-3">
                <Link :href="route('search.products')" class="tw-font-semibold tw-text-gray-900 tw-underline">{{ t('Browse products') }}</Link>
            </div>
        </div>

        <div v-else class="tw-overflow-x-auto">
            <table class="tw-w-full tw-text-xs tw-text-start">
                <thead class="tw-bg-gray-50 tw-text-gray-600">
                    <tr>
                        <th class="tw-px-5 tw-py-3">#</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Product') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-text-center">{{ t('Quantity') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Message') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Date') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="tw-divide-y tw-divide-gray-100">
                    <tr v-for="quote in rows" :key="quote.id">
                        <td class="tw-px-5 tw-py-3 tw-text-gray-500">{{ quote.id }}</td>
                        <td class="tw-px-5 tw-py-3 tw-font-semibold">
                            <Link v-if="quote.product?.slug" :href="route('products.show', quote.product.slug)" class="hover:tw-underline">
                                {{ quote.product.name }}
                            </Link>
                            <span v-else class="tw-text-gray-400">{{ t('Unavailable product') }}</span>
                        </td>
                        <td class="tw-px-5 tw-py-3 tw-text-center tw-font-bold">{{ quote.qty }}</td>
                        <td class="tw-px-5 tw-py-3 tw-text-gray-600 tw-max-w-xs tw-truncate" :title="quote.message || ''">{{ quote.message || '—' }}</td>
                        <td class="tw-px-5 tw-py-3 tw-text-gray-500">{{ formatDate(quote.created_at) }}</td>
                        <td class="tw-px-5 tw-py-3"><StatusPill :label="quote.status?.label" :color="quote.status?.color" /></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="tw-p-4">
            <Pagination :paginator="items" />
        </div>
    </div>
</template>
