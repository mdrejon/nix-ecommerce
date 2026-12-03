<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import FlashMessages from '@panel/Components/Layout/FlashMessages.vue';
import ImpersonationBanner from '@panel/Components/Layout/ImpersonationBanner.vue';

/**
 * Mobile-first shell for the delivery-man panel (`/delivery`). Delivery men have no
 * admin/vendor access, so this layout links only to delivery routes.
 */
const page = usePage();
const { t } = useTrans();

const user = computed(() => page.props.auth?.user || {});
const siteName = computed(() => page.props.settings?.site_name || 'NIX eCommerce');
const currentPath = computed(() => (page.url || '').split('?')[0]);

const navItems = computed(() => [
    { label: t('Deliveries'), routeName: 'delivery.index', icon: 'feather icon-truck' },
    { label: t('Earnings'), routeName: 'delivery.withdrawals.index', icon: 'feather icon-credit-card' },
].filter((item) => route().has(item.routeName)));

function isActive(item) {
    return currentPath.value === new URL(route(item.routeName), window.location.origin).pathname;
}

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="nix-delivery-shell min-vh-100 bg-light pb-5">
        <FlashMessages />

        <header class="bg-white border-bottom sticky-top shadow-sm">
            <div class="container-fluid px-3 py-2 d-flex align-items-center justify-content-between gap-2" style="max-width: 1140px">
                <Link :href="route('delivery.index')" class="fw-bold text-dark text-decoration-none text-truncate">
                    <i class="feather icon-truck text-primary me-1" />{{ siteName }}
                    <span class="small text-muted fw-normal d-none d-sm-inline">· {{ t('Delivery') }}</span>
                </Link>
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted text-truncate d-none d-sm-inline" style="max-width: 160px">{{ user.name }}</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" :aria-label="t('Sign Out')" @click="logout">
                        <i class="feather icon-log-out" /><span class="d-none d-sm-inline ms-1">{{ t('Sign Out') }}</span>
                    </button>
                </div>
            </div>
            <nav class="container-fluid px-3 d-flex gap-1 overflow-auto" style="max-width: 1140px" :aria-label="t('Delivery navigation')">
                <Link
                    v-for="item in navItems"
                    :key="item.routeName"
                    :href="route(item.routeName)"
                    class="btn btn-sm rounded-0 border-0 border-bottom border-2 px-3 py-2 text-nowrap"
                    :class="isActive(item) ? 'border-primary text-primary fw-semibold' : 'border-transparent text-muted'"
                    :aria-current="isActive(item) ? 'page' : undefined"
                >
                    <i :class="item.icon" class="me-1" />{{ item.label }}
                </Link>
            </nav>
        </header>

        <main class="container-fluid px-3 pt-3" style="max-width: 1140px" data-page-transition>
            <ImpersonationBanner />
            <slot />
        </main>
    </div>
</template>
