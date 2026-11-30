<script setup>
import { computed, onMounted } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDateTime } from '@shared/utils/format';
import { useCartStore } from '@storefront/stores/cart';

const props = defineProps({
    order: { type: Object, required: true },
});

const page = usePage();
const { format: formatMoney } = useMoney();
const { t } = useTrans();
const cart = useCartStore();

onMounted(() => {
    cart.fetch();
});

const isPaymentFailed = computed(
    () => props.order.payment_status === 'failed' || Boolean(page.props.flash?.error),
);
</script>

<template>
    <Head :title="`${t('Order')} #${order.number}`" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0">
        <div class="tw-max-w-3xl tw-mx-auto tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-6 sm:tw-p-8 tw-space-y-6">
            <div class="tw-text-center tw-space-y-2">
                <div
                    class="tw-w-14 tw-h-14 tw-mx-auto tw-rounded-full tw-flex tw-items-center tw-justify-center"
                    :class="isPaymentFailed ? 'tw-bg-red-50 tw-text-red-600' : 'tw-bg-emerald-50 tw-text-emerald-600'"
                >
                    <i class="fas tw-text-2xl" :class="isPaymentFailed ? 'fa-exclamation-triangle' : 'fa-check-circle'" />
                </div>

                <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900">
                    {{ isPaymentFailed ? t('Order Placed — Payment Incomplete') : t('Thank You For Your Order!') }}
                </h1>
                <p class="tw-text-xs tw-text-gray-500">
                    {{ t('Order Number') }}: <strong class="tw-text-gray-900">#{{ order.number }}</strong>
                    <span v-if="order.placed_at" class="tw-ms-2">&bull; {{ formatDateTime(order.placed_at) }}</span>
                </p>

                <div v-if="order.payment_status !== 'paid' && order.payment_method && !['cod', 'bank_transfer'].includes(order.payment_method)" class="tw-pt-2">
                    <a
                        :href="route('payment.retry', order.number)"
                        class="tw-inline-flex tw-items-center tw-gap-2 tw-px-5 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                    >
                        <i class="fas fa-redo" />
                        <span>{{ t('Retry Payment') }}</span>
                    </a>
                </div>
            </div>

            <!-- Items Summary -->
            <div class="tw-border-t tw-border-gray-200 tw-pt-5 tw-space-y-4">
                <div v-for="sub in order.sub_orders || []" :key="sub.id" class="tw-space-y-2">
                    <p class="tw-text-xs tw-font-bold tw-text-gray-700">
                        {{ sub.vendor_name || t('In-House Store') }} ({{ sub.number }})
                    </p>
                    <div
                        v-for="item in sub.items || []"
                        :key="item.id"
                        class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-py-1.5 tw-border-b tw-border-gray-100"
                    >
                        <span>{{ item.product_name }} &times; {{ item.qty }}</span>
                        <span class="tw-font-semibold">{{ formatMoney(item.subtotal) }}</span>
                    </div>
                </div>
            </div>

            <!-- Totals -->
            <div class="tw-bg-gray-50 tw-rounded-lg tw-p-4 tw-space-y-1.5 tw-text-xs">
                <div class="tw-flex tw-justify-between tw-text-gray-600">
                    <span>{{ t('Subtotal') }}</span>
                    <span>{{ formatMoney(order.subtotal) }}</span>
                </div>
                <div v-if="order.discount_total > 0" class="tw-flex tw-justify-between tw-text-emerald-700">
                    <span>{{ t('Discount') }}</span>
                    <span>-{{ formatMoney(order.discount_total) }}</span>
                </div>
                <div class="tw-flex tw-justify-between tw-text-gray-600">
                    <span>{{ t('Shipping') }}</span>
                    <span>{{ formatMoney(order.shipping_total) }}</span>
                </div>
                <div class="tw-flex tw-justify-between tw-text-gray-600">
                    <span>{{ t('Tax') }}</span>
                    <span>{{ formatMoney(order.tax_total) }}</span>
                </div>
                <div class="tw-flex tw-justify-between tw-text-sm tw-font-bold tw-text-gray-950 tw-pt-2 tw-border-t tw-border-gray-200">
                    <span>{{ t('Grand Total') }}</span>
                    <span>{{ formatMoney(order.grand_total) }}</span>
                </div>
            </div>

            <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-center tw-gap-3 tw-pt-2">
                <Link
                    :href="route('account.orders.show', order.number)"
                    class="tw-px-5 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                >
                    {{ t('View Order Details') }}
                </Link>
                <Link
                    :href="route('home')"
                    class="tw-px-5 tw-py-2.5 tw-rounded-md tw-border tw-border-gray-300 tw-text-xs tw-font-semibold tw-text-gray-800"
                >
                    {{ t('Continue Shopping') }}
                </Link>
            </div>
        </div>
    </div>
</template>
