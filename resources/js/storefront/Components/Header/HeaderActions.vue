<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useMoney } from '@shared/composables/useMoney';
import { useClickOutside } from '@shared/composables/useClickOutside';
import { useCartStore } from '@storefront/stores/cart';
import { useUiStore } from '@storefront/stores/ui';

const page = usePage();
const { t } = useTrans();
const { format: formatMoney } = useMoney();
const cart = useCartStore();
const ui = useUiStore();

const accountOpen = ref(false);
const accountRef = ref(null);
useClickOutside(accountRef, () => {
    accountOpen.value = false;
});

const user = computed(() => page.props.auth?.user || null);
const wishlistCount = computed(() => Number(page.props.wishlist?.count ?? 0));
const cartCount = computed(() => (cart.loaded ? cart.count : Number(page.props.cart?.count ?? 0)));
const cartSubtotal = computed(() => (cart.loaded ? cart.subtotal : Number(page.props.cart?.subtotal ?? 0)));

function logout() {
    accountOpen.value = false;
    router.post(route('logout'));
}
</script>

<template>
    <div class="tw-flex tw-items-center tw-gap-4 sm:tw-gap-5">
        <!-- Account / Sign in -->
        <div ref="accountRef" class="tw-relative">
            <template v-if="user">
                <button
                    type="button"
                    class="tw-flex tw-items-center tw-gap-2 tw-text-gray-800 hover:tw-text-gray-950 focus:tw-outline-none"
                    @click="accountOpen = !accountOpen"
                >
                    <img
                        v-if="user.avatar_url"
                        :src="user.avatar_url"
                        :alt="user.name"
                        class="tw-w-8 tw-h-8 tw-rounded-full tw-object-cover tw-border tw-border-gray-200"
                    />
                    <span
                        v-else
                        class="tw-w-8 tw-h-8 tw-rounded-full tw-bg-gray-100 tw-text-gray-700 tw-flex tw-items-center tw-justify-center tw-text-xs tw-font-bold"
                    >
                        {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                    </span>
                    <div class="tw-hidden xl:tw-block tw-text-start tw-leading-tight">
                        <div class="tw-text-[11px] tw-text-gray-500">{{ t('Hello,') }}</div>
                        <div class="tw-text-xs tw-font-semibold tw-max-w-[100px] tw-truncate">{{ user.name }}</div>
                    </div>
                </button>

                <div
                    v-if="accountOpen"
                    class="tw-absolute tw-end-0 tw-mt-2 tw-w-48 tw-bg-white tw-rounded-md tw-shadow-lg tw-border tw-border-gray-200 tw-py-1.5 tw-z-50 tw-text-xs"
                >
                    <Link
                        :href="route('account.dashboard')"
                        class="tw-block tw-px-4 tw-py-2 tw-text-gray-700 hover:tw-bg-gray-50"
                        @click="accountOpen = false"
                    >
                        {{ t('Dashboard') }}
                    </Link>
                    <Link
                        :href="route('account.orders.index')"
                        class="tw-block tw-px-4 tw-py-2 tw-text-gray-700 hover:tw-bg-gray-50"
                        @click="accountOpen = false"
                    >
                        {{ t('My Orders') }}
                    </Link>
                    <Link
                        :href="route('account.wishlist.index')"
                        class="tw-block tw-px-4 tw-py-2 tw-text-gray-700 hover:tw-bg-gray-50"
                        @click="accountOpen = false"
                    >
                        {{ t('Wishlist') }}
                    </Link>
                    <Link
                        :href="route('account.profile.edit')"
                        class="tw-block tw-px-4 tw-py-2 tw-text-gray-700 hover:tw-bg-gray-50"
                        @click="accountOpen = false"
                    >
                        {{ t('Profile') }}
                    </Link>
                    <div class="tw-border-t tw-border-gray-100 tw-my-1" />
                    <button
                        type="button"
                        class="tw-w-full tw-text-start tw-px-4 tw-py-2 tw-text-red-600 hover:tw-bg-red-50"
                        @click="logout"
                    >
                        {{ t('Sign Out') }}
                    </button>
                </div>
            </template>

            <template v-else>
                <Link
                    :href="route('login')"
                    class="tw-flex tw-items-center tw-gap-2 tw-text-gray-800 hover:tw-text-gray-950"
                >
                    <span class="tw-w-9 tw-h-9 tw-rounded-full tw-bg-gray-100 tw-flex tw-items-center tw-justify-center">
                        <i class="far fa-user tw-text-base tw-text-gray-700" />
                    </span>
                    <div class="tw-hidden xl:tw-block tw-text-start tw-leading-tight">
                        <div class="tw-text-[11px] tw-text-gray-500">{{ t('Sign In') }}</div>
                        <div class="tw-text-xs tw-font-semibold">{{ t('Account') }}</div>
                    </div>
                </Link>
            </template>
        </div>

        <!-- Wishlist -->
        <Link
            :href="user ? route('account.wishlist.index') : route('login')"
            class="tw-relative tw-flex tw-items-center tw-text-gray-800 hover:tw-text-gray-950"
            :aria-label="t('Wishlist')"
        >
            <span class="tw-w-9 tw-h-9 tw-rounded-full tw-bg-gray-100 tw-flex tw-items-center tw-justify-center">
                <i class="far fa-heart tw-text-base tw-text-gray-700" />
            </span>
            <span
                v-if="wishlistCount > 0"
                class="tw-absolute -tw-top-1 -tw-end-1 tw-min-w-[18px] tw-h-[18px] tw-px-1 tw-rounded-full primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-[10px] tw-font-bold tw-flex tw-items-center tw-justify-center"
            >
                {{ wishlistCount }}
            </span>
        </Link>

        <!-- Cart Drawer Trigger -->
        <button
            type="button"
            class="tw-relative tw-flex tw-items-center tw-gap-2 tw-text-gray-800 hover:tw-text-gray-950 focus:tw-outline-none"
            :aria-label="t('Cart')"
            @click="ui.openCartDrawer()"
        >
            <span class="tw-relative tw-w-9 tw-h-9 tw-rounded-full tw-bg-gray-100 tw-flex tw-items-center tw-justify-center">
                <i class="fas fa-shopping-bag tw-text-base tw-text-gray-700" />
                <span
                    class="tw-absolute -tw-top-1 -tw-end-1 tw-min-w-[18px] tw-h-[18px] tw-px-1 tw-rounded-full primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-[10px] tw-font-bold tw-flex tw-items-center tw-justify-center"
                >
                    {{ cartCount }}
                </span>
            </span>
            <div class="tw-hidden lg:tw-block tw-text-start tw-leading-tight">
                <div class="tw-text-[11px] tw-text-gray-500">{{ t('Your Cart') }}</div>
                <div class="tw-text-xs tw-font-bold">{{ formatMoney(cartSubtotal) }}</div>
            </div>
        </button>
    </div>
</template>
