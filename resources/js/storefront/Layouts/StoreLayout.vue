<script setup>
import { computed, onMounted, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import FlashToasts from '@shared/components/FlashToasts.vue';
import { useTrans } from '@shared/composables/useTrans';
import { useCartStore } from '@storefront/stores/cart';
import TopBar from '@storefront/Components/Header/TopBar.vue';
import MainHeader from '@storefront/Components/Header/MainHeader.vue';
import MegaMenu from '@storefront/Components/Header/MegaMenu.vue';
import MobileNav from '@storefront/Components/Header/MobileNav.vue';
import Footer from '@storefront/Components/Footer/Footer.vue';
import CartDrawer from '@storefront/Components/Cart/CartDrawer.vue';
import PopupModal from '@storefront/Components/Marketing/PopupModal.vue';
import QuickViewModal from '@storefront/Components/Product/QuickViewModal.vue';
import CompareBar from '@storefront/Components/Product/CompareBar.vue';
import ChatWidget from '@modules/Ticket/resources/js/Components/ChatWidget.vue';

const page = usePage();
const { t } = useTrans();
const cart = useCartStore();

const direction = computed(() => page.props.direction || 'ltr');
const locale = computed(() => page.props.locale || 'en');
const impersonating = computed(() => Boolean(page.props.impersonating));
const primaryColor = computed(() => page.props.settings?.theme?.primary_color || '#fcca19');

function syncDocumentAttributes() {
    if (typeof document === 'undefined') {
        return;
    }
    document.documentElement.setAttribute('dir', direction.value);
    document.documentElement.setAttribute('lang', locale.value);
    document.documentElement.style.setProperty('--primary-color', primaryColor.value);
}

watch([direction, locale, primaryColor], syncDocumentAttributes, { immediate: true });

onMounted(() => {
    cart.fetch();
});

function leaveImpersonation() {
    router.post(route('impersonate.leave'));
}
</script>

<template>
    <div class="nix-store-layout tw-min-h-screen tw-flex tw-flex-col tw-bg-white" :dir="direction">
        <FlashToasts />

        <div
            v-if="impersonating"
            class="tw-bg-amber-600 tw-text-white tw-text-xs tw-py-2 tw-px-4 tw-flex tw-items-center tw-justify-center tw-gap-3"
        >
            <span>{{ t('You are currently viewing the store as an impersonated user.') }}</span>
            <button
                type="button"
                class="tw-px-2.5 tw-py-0.5 tw-rounded tw-bg-white tw-text-amber-700 tw-font-semibold hover:tw-bg-amber-50"
                @click="leaveImpersonation"
            >
                {{ t('Leave Impersonation') }}
            </button>
        </div>

        <TopBar />

        <header class="tw-sticky tw-top-0 tw-z-40 tw-bg-white tw-shadow-sm">
            <MainHeader />
            <MegaMenu />
        </header>

        <MobileNav />

        <main class="tw-flex-1" data-page-transition>
            <slot />
        </main>

        <Footer />
        <CartDrawer />
        <QuickViewModal />
        <CompareBar />
        <ChatWidget v-if="page.props.settings?.modules?.Ticket" />
        <PopupModal />
    </div>
</template>
