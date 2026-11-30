<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Pagination from '@storefront/Components/UI/Pagination.vue';

const props = defineProps({
    orders: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const rows = computed(() => props.orders?.data || []);
</script>

<template>
    <Head :title="t('My Orders')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
        <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Order History') }}</h1>
        </div>

        <div v-if="rows.length === 0" class="tw-p-12 tw-text-center tw-space-y-3">
            <p class="tw-text-sm tw-text-gray-500">{{ t('No orders found.') }}</p>
            <Link
                :href="route('search.products')"
                class="tw-inline-block tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
            >
                {{ t('Shop Now') }}
            </Link>
        </div>

        <div v-else class="tw-overflow-x-auto">
            <table class="tw-w-full tw-text-xs tw-text-start">
                <thead class="tw-bg-gray-50 tw-text-gray-600">
                    <tr>
                        <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Order #') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Date') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Status') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Payment') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Total') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="tw-divide-y tw-divide-gray-100">
                    <tr v-for="order in rows" :key="order.id">
                        <td class="tw-px-5 tw-py-3.5 tw-font-bold tw-text-gray-900">#{{ order.number }}</td>
                        <td class="tw-px-5 tw-py-3.5 tw-text-gray-600">{{ formatDate(order.placed_at) }}</td>
                        <td class="tw-px-5 tw-py-3.5">
                            <span class="tw-px-2 py-0.5 tw-rounded-full tw-bg-gray-100 tw-text-gray-800 tw-font-semibold">
                                {{ order.status?.name || '-' }}
                            </span>
                        </td>
                        <td class="tw-px-5 tw-py-3.5 tw-text-gray-600">
                            {{ order.payment_status_label || order.payment_status }}
                        </td>
                        <td class="tw-px-5 tw-py-3.5 tw-font-bold tw-text-gray-900">
                            {{ formatMoney(order.grand_total) }}
                        </td>
                        <td class="tw-px-5 tw-py-3.5 tw-text-end tw-space-x-3">
                            <Link
                                :href="route('account.orders.show', order.number)"
                                class="tw-font-semibold tw-text-amber-700 hover:tw-underline"
                            >
                                {{ t('View') }}
                            </Link>
                            <a
                                :href="route('account.orders.invoice', order.number)"
                                target="_blank"
                                class="tw-text-gray-600 hover:tw-text-gray-900"
                            >
                                {{ t('Invoice') }}
                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="tw-p-4">
            <Pagination :paginator="orders" />
        </div>
    </div>
</template>
