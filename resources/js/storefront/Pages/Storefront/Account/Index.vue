<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';

defineProps({
    counts: { type: Object, default: () => ({}) },
    recent_orders: { type: Array, default: () => [] },
    default_shipping_address: { type: Object, default: null },
    default_billing_address: { type: Object, default: null },
    wallet: { type: Object, default: () => ({ balance: 0, currency: 'BDT' }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
</script>

<template>
    <Head :title="t('My Account')" />

    <div class="tw-space-y-6">
        <!-- Stat Cards -->
        <div class="tw-grid tw-grid-cols-2 sm:tw-grid-cols-4 tw-gap-4">
            <Link
                :href="route('account.orders.index')"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 hover:tw-border-[#fcca19] tw-transition"
            >
                <p class="tw-text-xs tw-text-gray-500">{{ t('Total Orders') }}</p>
                <p class="tw-text-2xl tw-font-bold tw-text-gray-900 tw-mt-1">{{ counts.orders || 0 }}</p>
            </Link>
            <Link
                :href="route('account.orders.index')"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 hover:tw-border-[#fcca19] tw-transition"
            >
                <p class="tw-text-xs tw-text-gray-500">{{ t('Active Orders') }}</p>
                <p class="tw-text-2xl tw-font-bold tw-text-amber-600 tw-mt-1">{{ counts.pending_orders || 0 }}</p>
            </Link>
            <Link
                :href="route('account.wishlist.index')"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 hover:tw-border-[#fcca19] tw-transition"
            >
                <p class="tw-text-xs tw-text-gray-500">{{ t('Wishlist') }}</p>
                <p class="tw-text-2xl tw-font-bold tw-text-gray-900 tw-mt-1">{{ counts.wishlist || 0 }}</p>
            </Link>
            <Link
                :href="route('account.wallet.index')"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 hover:tw-border-[#fcca19] tw-transition"
            >
                <p class="tw-text-xs tw-text-gray-500">{{ t('Wallet Balance') }}</p>
                <p class="tw-text-xl tw-font-bold tw-text-emerald-700 tw-mt-1">{{ formatMoney(wallet.balance || 0) }}</p>
            </Link>
        </div>

        <!-- Default Addresses -->
        <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 tw-gap-4">
            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-2">
                <div class="tw-flex tw-items-center tw-justify-between">
                    <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Default Shipping Address') }}</h2>
                    <Link :href="route('account.addresses.index')" class="tw-text-xs tw-text-amber-700 hover:tw-underline">
                        {{ t('Manage') }}
                    </Link>
                </div>
                <div v-if="default_shipping_address" class="tw-text-xs tw-text-gray-600 tw-space-y-0.5">
                    <p class="tw-font-semibold tw-text-gray-900">{{ default_shipping_address.first_name }} {{ default_shipping_address.last_name }}</p>
                    <p>{{ default_shipping_address.address_1 }}</p>
                    <p>{{ [default_shipping_address.city?.name || default_shipping_address.city_name, default_shipping_address.country?.name].filter(Boolean).join(', ') }}</p>
                    <p>{{ default_shipping_address.phone }}</p>
                </div>
                <p v-else class="tw-text-xs tw-text-gray-400">{{ t('No default shipping address saved.') }}</p>
            </div>

            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-2">
                <div class="tw-flex tw-items-center tw-justify-between">
                    <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Default Billing Address') }}</h2>
                    <Link :href="route('account.addresses.index')" class="tw-text-xs tw-text-amber-700 hover:tw-underline">
                        {{ t('Manage') }}
                    </Link>
                </div>
                <div v-if="default_billing_address" class="tw-text-xs tw-text-gray-600 tw-space-y-0.5">
                    <p class="tw-font-semibold tw-text-gray-900">{{ default_billing_address.first_name }} {{ default_billing_address.last_name }}</p>
                    <p>{{ default_billing_address.address_1 }}</p>
                    <p>{{ [default_billing_address.city?.name || default_billing_address.city_name, default_billing_address.country?.name].filter(Boolean).join(', ') }}</p>
                    <p>{{ default_billing_address.phone }}</p>
                </div>
                <p v-else class="tw-text-xs tw-text-gray-400">{{ t('No default billing address saved.') }}</p>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
            <div class="tw-flex tw-items-center tw-justify-between tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
                <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Recent Orders') }}</h2>
                <Link :href="route('account.orders.index')" class="tw-text-xs tw-font-semibold tw-text-amber-700 hover:tw-underline">
                    {{ t('View All') }}
                </Link>
            </div>

            <div v-if="recent_orders.length === 0" class="tw-p-8 tw-text-center tw-text-xs tw-text-gray-500">
                {{ t('You have not placed any orders yet.') }}
            </div>

            <div v-else class="tw-overflow-x-auto">
                <table class="tw-w-full tw-text-xs tw-text-start">
                    <thead class="tw-bg-gray-50 tw-text-gray-600">
                        <tr>
                            <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Order #') }}</th>
                            <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Date') }}</th>
                            <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Status') }}</th>
                            <th class="tw-px-5 tw-py-3 tw-font-semibold">{{ t('Total') }}</th>
                            <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="tw-divide-y tw-divide-gray-100">
                        <tr v-for="order in recent_orders" :key="order.id">
                            <td class="tw-px-5 tw-py-3 tw-font-bold tw-text-gray-900">#{{ order.number }}</td>
                            <td class="tw-px-5 tw-py-3 tw-text-gray-600">{{ formatDate(order.placed_at) }}</td>
                            <td class="tw-px-5 tw-py-3">
                                <span class="tw-px-2 py-0.5 tw-rounded-full tw-bg-gray-100 tw-text-gray-800 tw-font-semibold">
                                    {{ order.status?.name || '-' }}
                                </span>
                            </td>
                            <td class="tw-px-5 tw-py-3 tw-font-semibold tw-text-gray-900">{{ formatMoney(order.grand_total) }}</td>
                            <td class="tw-px-5 tw-py-3 tw-text-end">
                                <Link
                                    :href="route('account.orders.show', order.number)"
                                    class="tw-font-semibold tw-text-amber-700 hover:tw-underline"
                                >
                                    {{ t('Details') }}
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
