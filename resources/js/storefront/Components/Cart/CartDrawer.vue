<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useMoney } from '@shared/composables/useMoney';
import { useCartStore } from '@storefront/stores/cart';
import { useUiStore } from '@storefront/stores/ui';
import CartLine from './CartLine.vue';

const { t } = useTrans();
const { format: formatMoney } = useMoney();
const cart = useCartStore();
const ui = useUiStore();
</script>

<template>
    <Teleport to="body">
        <div v-if="ui.cartDrawerOpen" class="tw-fixed tw-inset-0 tw-z-50">
            <div class="tw-fixed tw-inset-0 tw-bg-black/50" @click="ui.closeCartDrawer()" />

            <aside class="tw-fixed tw-top-0 tw-end-0 tw-bottom-0 tw-w-96 tw-max-w-[90vw] tw-bg-white tw-shadow-2xl tw-flex tw-flex-col">
                <div class="tw-flex tw-items-center tw-justify-between tw-px-5 tw-py-4 tw-border-b tw-border-gray-200">
                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900">
                        {{ t('Shopping Cart') }} ({{ cart.count }})
                    </h2>
                    <button
                        type="button"
                        class="tw-p-1.5 tw-text-gray-500 hover:tw-text-gray-900"
                        :aria-label="t('Close cart')"
                        @click="ui.closeCartDrawer()"
                    >
                        <i class="fas fa-times" />
                    </button>
                </div>

                <div class="tw-flex-1 tw-overflow-y-auto tw-px-5">
                    <div v-if="cart.loading && !cart.loaded" class="tw-py-12 tw-text-center tw-text-sm tw-text-gray-500">
                        {{ t('Loading cart...') }}
                    </div>

                    <div v-else-if="cart.flatItems.length === 0" class="tw-py-16 tw-text-center tw-space-y-4">
                        <div class="tw-w-14 tw-h-14 tw-mx-auto tw-rounded-full tw-bg-gray-100 tw-flex tw-items-center tw-justify-center tw-text-gray-400">
                            <i class="fas fa-shopping-bag tw-text-xl" />
                        </div>
                        <p class="tw-text-sm tw-text-gray-600">{{ t('Your shopping cart is empty.') }}</p>
                        <Link
                            :href="route('search.products')"
                            class="tw-inline-block tw-px-5 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-semibold"
                            @click="ui.closeCartDrawer()"
                        >
                            {{ t('Continue Shopping') }}
                        </Link>
                    </div>

                    <div v-else>
                        <CartLine
                            v-for="item in cart.flatItems"
                            :key="item.id"
                            :item="item"
                            :mutating="cart.mutating"
                            compact
                            @update-qty="cart.updateQty"
                            @remove="cart.removeItem"
                        />
                    </div>
                </div>

                <div v-if="cart.flatItems.length > 0" class="tw-p-5 tw-border-t tw-border-gray-200 tw-bg-gray-50 tw-space-y-3">
                    <div class="tw-flex tw-items-center tw-justify-between tw-text-sm">
                        <span class="tw-text-gray-600">{{ t('Subtotal') }}</span>
                        <span class="tw-font-bold tw-text-gray-900">{{ formatMoney(cart.subtotal) }}</span>
                    </div>
                    <div class="tw-grid tw-grid-cols-2 tw-gap-2.5">
                        <Link
                            :href="route('cart.index')"
                            class="tw-py-2.5 tw-text-center tw-rounded tw-border tw-border-gray-300 tw-bg-white tw-text-gray-800 tw-text-xs tw-font-semibold hover:tw-bg-gray-100"
                            @click="ui.closeCartDrawer()"
                        >
                            {{ t('View Cart') }}
                        </Link>
                        <Link
                            :href="route('checkout.index')"
                            class="tw-py-2.5 tw-text-center tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold hover:tw-brightness-95"
                            @click="ui.closeCartDrawer()"
                        >
                            {{ t('Checkout') }}
                        </Link>
                    </div>
                </div>
            </aside>
        </div>
    </Teleport>
</template>
