<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useCartStore } from '@storefront/stores/cart';
import CouponForm from './CouponForm.vue';

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const cart = useCartStore();
</script>

<template>
    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4">
        <h2 class="tw-text-base tw-font-bold tw-text-gray-900 tw-pb-3 tw-border-b tw-border-gray-100">
            {{ t('Order Summary') }}
        </h2>

        <CouponForm />

        <div class="tw-space-y-2.5 tw-text-sm tw-pt-2 tw-border-t tw-border-gray-100">
            <div class="tw-flex tw-items-center tw-justify-between tw-text-gray-600">
                <span>{{ t('Subtotal') }}</span>
                <span class="tw-font-semibold tw-text-gray-900">{{ formatMoney(cart.subtotal) }}</span>
            </div>
            <div v-if="cart.discount > 0" class="tw-flex tw-items-center tw-justify-between tw-text-emerald-700">
                <span>{{ t('Discount') }}</span>
                <span class="tw-font-semibold">-{{ formatMoney(cart.discount) }}</span>
            </div>
            <div class="tw-flex tw-items-center tw-justify-between tw-text-base tw-font-bold tw-text-gray-950 tw-pt-2.5 tw-border-t tw-border-gray-200">
                <span>{{ t('Estimated Total') }}</span>
                <span>{{ formatMoney(cart.total) }}</span>
            </div>
        </div>

        <Link
            :href="route('checkout.index')"
            class="tw-block tw-w-full tw-py-3 tw-text-center tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
        >
            {{ t('Proceed to Checkout') }}
        </Link>

        <Link
            :href="route('search.products')"
            class="tw-block tw-text-center tw-text-xs tw-font-medium tw-text-gray-600 hover:tw-text-gray-900"
        >
            {{ t('Continue Shopping') }}
        </Link>
    </div>
</template>
