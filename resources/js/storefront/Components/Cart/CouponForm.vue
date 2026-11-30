<script setup>
import { ref } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import { useCartStore } from '@storefront/stores/cart';

const { t } = useTrans();
const cart = useCartStore();
const code = ref('');

async function apply() {
    const trimmed = code.value.trim();
    if (!trimmed) {
        return;
    }
    try {
        await cart.applyCoupon(trimmed);
        code.value = '';
    } catch {
        // Error toast already shown by cart store.
    }
}
</script>

<template>
    <div class="tw-space-y-3">
        <form class="tw-flex tw-gap-2" @submit.prevent="apply">
            <input
                v-model="code"
                type="text"
                :placeholder="t('Enter coupon code')"
                class="tw-flex-1 tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
            />
            <button
                type="submit"
                :disabled="cart.mutating || !code.trim()"
                class="tw-h-9 tw-px-4 tw-rounded tw-bg-gray-900 tw-text-white tw-text-xs tw-font-semibold hover:tw-bg-gray-800 disabled:tw-opacity-50"
            >
                {{ t('Apply') }}
            </button>
        </form>

        <div v-if="cart.coupons.length" class="tw-flex tw-flex-wrap tw-gap-2">
            <span
                v-for="coupon in cart.coupons"
                :key="coupon.code || coupon"
                class="tw-inline-flex tw-items-center tw-gap-1.5 tw-px-2.5 tw-py-1 tw-rounded-full tw-bg-emerald-50 tw-text-emerald-800 tw-text-xs tw-font-semibold"
            >
                <i class="fas fa-tag tw-text-[10px]" />
                <span>{{ coupon.code || coupon }}</span>
                <button
                    type="button"
                    class="tw-text-emerald-700 hover:tw-text-red-600"
                    :disabled="cart.mutating"
                    :aria-label="t('Remove coupon')"
                    @click="cart.removeCoupon(coupon.code || coupon)"
                >
                    <i class="fas fa-times tw-text-[10px]" />
                </button>
            </span>
        </div>
    </div>
</template>
