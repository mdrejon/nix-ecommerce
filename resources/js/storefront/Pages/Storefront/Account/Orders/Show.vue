<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { formatDateTime } from '@shared/utils/format';

const props = defineProps({
    order: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

async function cancelSubOrder(subOrderId = null) {
    const ok = await confirm({
        title: t('Cancel Order'),
        text: t('Are you sure you want to cancel this order?'),
        confirmText: t('Yes, Cancel'),
        danger: true,
    });
    if (!ok) {
        return;
    }
    router.post(route('account.orders.cancel', props.order.number), {
        sub_order_id: subOrderId,
    }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('Order')} #${order.number}`" />

    <div class="tw-space-y-5">
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
            <div>
                <Link :href="route('account.orders.index')" class="tw-text-xs tw-text-gray-500 hover:tw-text-gray-900">
                    &larr; {{ t('Back to Orders') }}
                </Link>
                <h1 class="tw-text-lg tw-font-bold tw-text-gray-900 tw-mt-1">
                    {{ t('Order') }} #{{ order.number }}
                </h1>
                <p class="tw-text-xs tw-text-gray-500">
                    {{ formatDateTime(order.dates?.placed_at || order.dates?.created_at) }}
                </p>
            </div>

            <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
                <a
                    :href="route('account.orders.invoice', order.number)"
                    target="_blank"
                    class="tw-px-3.5 tw-py-2 tw-rounded tw-border tw-border-gray-300 tw-text-xs tw-font-semibold hover:tw-bg-gray-50"
                >
                    <i class="fas fa-file-invoice tw-me-1.5" />
                    {{ t('Invoice') }}
                </a>
                <a
                    v-if="order.payment?.status !== 'paid' && order.payment?.method && !['cod', 'bank_transfer'].includes(order.payment.method)"
                    :href="route('payment.retry', order.number)"
                    class="tw-px-3.5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                >
                    {{ t('Pay Now') }}
                </a>
                <button
                    v-if="order.status?.customer_can_cancel"
                    type="button"
                    class="tw-px-3.5 tw-py-2 tw-rounded tw-bg-red-50 tw-text-red-600 tw-text-xs tw-font-semibold hover:tw-bg-red-100"
                    @click="cancelSubOrder(null)"
                >
                    {{ t('Cancel Order') }}
                </button>
            </div>
        </div>

        <!-- Sub-orders & Shipments -->
        <div
            v-for="sub in order.sub_orders || []"
            :key="sub.id"
            class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4"
        >
            <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-2 tw-pb-3 tw-border-b tw-border-gray-100">
                <div class="tw-flex tw-items-center tw-gap-2 text-xs">
                    <span class="tw-font-bold tw-text-gray-900">{{ sub.vendor?.name || t('In-House Store') }}</span>
                    <span class="tw-text-gray-400">({{ sub.number }})</span>
                </div>
                <div class="tw-flex tw-items-center tw-gap-2">
                    <span class="tw-px-2.5 tw-py-0.5 tw-rounded-full tw-bg-gray-100 tw-text-xs tw-font-semibold">
                        {{ sub.status?.name }}
                    </span>
                    <button
                        v-if="sub.status?.customer_can_cancel"
                        type="button"
                        class="tw-text-xs tw-text-red-600 hover:tw-underline"
                        @click="cancelSubOrder(sub.id)"
                    >
                        {{ t('Cancel') }}
                    </button>
                </div>
            </div>

            <div v-if="sub.tracking" class="tw-p-3 tw-rounded tw-bg-blue-50 tw-text-xs tw-text-blue-900">
                <strong>{{ t('Tracking') }}:</strong>
                {{ sub.tracking.provider_name }} &mdash; {{ sub.tracking.tracking_number }}
            </div>

            <div class="tw-divide-y tw-divide-gray-100">
                <div v-for="item in sub.items || []" :key="item.id" class="tw-py-3 tw-flex tw-items-center tw-justify-between tw-gap-4 tw-text-xs">
                    <div class="tw-flex tw-items-center tw-gap-3 tw-min-w-0">
                        <img
                            v-if="item.image_url"
                            :src="item.image_url"
                            :alt="item.product_name"
                            class="tw-w-12 tw-h-12 tw-rounded tw-object-cover tw-border tw-border-gray-200 tw-shrink-0"
                            loading="lazy"
                            decoding="async"
                        />
                        <div class="tw-min-w-0">
                            <p class="tw-font-semibold tw-text-gray-900 tw-truncate">{{ item.product_name }}</p>
                            <p v-if="item.variation_label" class="tw-text-[11px] tw-text-gray-500">{{ item.variation_label }}</p>
                            <p class="tw-text-[11px] tw-text-gray-500">{{ formatMoney(item.unit_price) }} &times; {{ item.qty }}</p>
                        </div>
                    </div>
                    <span class="tw-font-bold tw-text-gray-900 tw-shrink-0">{{ formatMoney(item.total ?? item.subtotal) }}</span>
                </div>
            </div>
        </div>

        <!-- Addresses & Totals -->
        <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 tw-gap-4">
            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-2 tw-text-xs">
                <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Shipping & Billing') }}</h2>
                <div v-if="order.addresses?.shipping" class="tw-text-gray-600">
                    <p class="tw-font-semibold tw-text-gray-800">{{ t('Ship to') }}: {{ order.addresses.shipping.first_name }} {{ order.addresses.shipping.last_name }}</p>
                    <p>{{ order.addresses.shipping.address_1 }}</p>
                    <p>{{ order.addresses.shipping.phone }}</p>
                </div>
            </div>

            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-2 tw-text-xs">
                <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Payment Summary') }}</h2>
                <div class="tw-flex tw-justify-between tw-text-gray-600">
                    <span>{{ t('Subtotal') }}</span>
                    <span>{{ formatMoney(order.totals?.subtotal) }}</span>
                </div>
                <div class="tw-flex tw-justify-between tw-text-gray-600">
                    <span>{{ t('Shipping') }}</span>
                    <span>{{ formatMoney(order.totals?.shipping_total) }}</span>
                </div>
                <div v-if="order.totals?.discount_total > 0" class="tw-flex tw-justify-between tw-text-emerald-700">
                    <span>{{ t('Discount') }}</span>
                    <span>-{{ formatMoney(order.totals.discount_total) }}</span>
                </div>
                <div class="tw-flex tw-justify-between tw-text-sm tw-font-bold tw-text-gray-950 tw-pt-2 tw-border-t tw-border-gray-100">
                    <span>{{ t('Grand Total') }}</span>
                    <span>{{ formatMoney(order.totals?.grand_total) }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
