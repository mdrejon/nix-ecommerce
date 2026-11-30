<script setup>
import { watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useCartStore } from '@storefront/stores/cart';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import CartLine from '@storefront/Components/Cart/CartLine.vue';
import CartSummary from '@storefront/Components/Cart/CartSummary.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    cart: {
        type: Object,
        default: () => ({ groups: [], subtotal: 0, discount: 0, coupons: [], count: 0 }),
    },
});

const { t } = useTrans();
const { confirm } = useConfirm();
const cartStore = useCartStore();

watch(
    () => props.cart,
    (next) => {
        if (next) {
            cartStore.applySummary(next);
        }
    },
    { immediate: true },
);

async function handleClear() {
    const ok = await confirm({
        title: t('Clear Shopping Cart'),
        text: t('Remove all items from your shopping cart?'),
        confirmText: t('Clear Cart'),
        danger: true,
    });
    if (ok) {
        await cartStore.clear();
    }
}
</script>

<template>
    <SeoHead :title="t('Shopping Cart')" noindex />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Shopping Cart') }]" />

        <div class="tw-flex tw-items-center tw-justify-between">
            <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900">
                {{ t('Shopping Cart') }} ({{ cartStore.count }})
            </h1>
            <button
                v-if="cartStore.flatItems.length > 0"
                type="button"
                class="tw-text-xs tw-font-semibold tw-text-red-600 hover:tw-underline"
                :disabled="cartStore.mutating"
                @click="handleClear"
            >
                {{ t('Clear Cart') }}
            </button>
        </div>

        <div
            v-if="cartStore.flatItems.length === 0"
            class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-12 tw-text-center tw-space-y-4"
        >
            <div class="tw-w-16 tw-h-16 tw-mx-auto tw-rounded-full tw-bg-gray-100 tw-flex tw-items-center tw-justify-center tw-text-gray-400">
                <i class="fas fa-shopping-bag tw-text-2xl" />
            </div>
            <h2 class="tw-text-lg tw-font-bold tw-text-gray-900">{{ t('Your cart is empty') }}</h2>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Looks like you have not added any products to your cart yet.') }}
            </p>
            <Link
                :href="route('search.products')"
                class="tw-inline-block tw-px-6 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold"
            >
                {{ t('Start Shopping') }}
            </Link>
        </div>

        <div v-else class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-6">
            <div class="lg:tw-col-span-8 tw-space-y-5">
                <div
                    v-for="(group, idx) in cartStore.groups"
                    :key="group.vendor_id || `in_house_${idx}`"
                    class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 sm:tw-p-5"
                >
                    <div class="tw-flex tw-items-center tw-gap-2 tw-pb-3 tw-border-b tw-border-gray-100 tw-text-xs tw-font-bold tw-text-gray-700">
                        <i class="fas fa-store tw-text-[#e0a800]" />
                        <Link
                            v-if="group.vendor"
                            :href="route('shop.show', group.vendor.slug)"
                            class="hover:tw-underline"
                        >
                            {{ group.vendor.name }}
                        </Link>
                        <span v-else>{{ t('In-House Store') }}</span>
                    </div>

                    <CartLine
                        v-for="item in group.items"
                        :key="item.id"
                        :item="item"
                        :mutating="cartStore.mutating"
                        @update-qty="cartStore.updateQty"
                        @remove="cartStore.removeItem"
                    />
                </div>
            </div>

            <div class="lg:tw-col-span-4">
                <CartSummary class="tw-sticky tw-top-28" />
            </div>
        </div>
    </div>
</template>
