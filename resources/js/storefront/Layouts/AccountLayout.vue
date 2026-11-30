<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { t } = useTrans();

const user = computed(() => page.props.auth?.user || {});
const currentPath = computed(() => (page.url || '').split('?')[0]);

const navItems = computed(() => {
    const items = [
        { label: t('Dashboard'), routeName: 'account.dashboard', icon: 'fas fa-tachometer-alt', exact: true },
        { label: t('My Orders'), routeName: 'account.orders.index', icon: 'fas fa-box-open' },
        { label: t('Wishlist'), routeName: 'account.wishlist.index', icon: 'far fa-heart' },
        { label: t('Addresses'), routeName: 'account.addresses.index', icon: 'fas fa-map-marker-alt' },
        { label: t('Reviews'), routeName: 'account.reviews.index', icon: 'far fa-star' },
        { label: t('Downloads'), routeName: 'account.downloads.index', icon: 'fas fa-download' },
        { label: t('Wallet'), routeName: 'account.wallet.index', icon: 'fas fa-wallet' },
    ];

    const modules = page.props.settings?.modules || {};
    const moduleItems = [
        { module: 'Refund', label: t('Refunds'), routeName: 'account.refunds.index', icon: 'fas fa-undo' },
        { module: 'Ticket', label: t('Support Tickets'), routeName: 'account.tickets.index', icon: 'fas fa-headset' },
        { module: 'B2B', label: t('Quote Requests'), routeName: 'account.b2b.quotes.index', icon: 'fas fa-handshake' },
        { module: 'Affiliate', label: t('Affiliate Program'), routeName: 'account.affiliate.index', icon: 'fas fa-bullhorn' },
        { module: 'FormBuilder', label: t('Verification (KYC)'), routeName: 'account.kyc.edit', icon: 'fas fa-id-card' },
    ];
    moduleItems.forEach(({ module, ...item }) => {
        if (modules[module] && route().has(item.routeName)) {
            items.push(item);
        }
    });

    items.push(
        { label: t('Notifications'), routeName: 'account.notifications.index', icon: 'far fa-bell' },
        { label: t('Profile'), routeName: 'account.profile.edit', icon: 'far fa-user' },
        { label: t('Password'), routeName: 'account.password.edit', icon: 'fas fa-key' },
    );

    return items;
});

function isActive(item) {
    const href = new URL(route(item.routeName), window.location.origin).pathname;
    if (item.exact) {
        return currentPath.value === href;
    }
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="nix-account-layout mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-8">
        <Head>
            <meta head-key="robots" name="robots" content="noindex, nofollow" />
        </Head>
        <div class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-6">
            <!-- Account Sidebar -->
            <aside class="lg:tw-col-span-3">
                <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
                    <div class="tw-p-5 tw-border-b tw-border-gray-100 tw-flex tw-items-center tw-gap-3">
                        <img
                            v-if="user.avatar_url"
                            :src="user.avatar_url"
                            :alt="user.name"
                            class="tw-w-12 tw-h-12 tw-rounded-full tw-object-cover tw-border tw-border-gray-200"
                        />
                        <span
                            v-else
                            class="tw-w-12 tw-h-12 tw-rounded-full primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-flex tw-items-center tw-justify-center tw-font-bold tw-text-lg"
                        >
                            {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                        </span>
                        <div class="tw-min-w-0">
                            <p class="tw-text-sm tw-font-bold tw-text-gray-900 tw-truncate">{{ user.name }}</p>
                            <p class="tw-text-xs tw-text-gray-500 tw-truncate">{{ user.email || user.phone }}</p>
                        </div>
                    </div>

                    <nav class="tw-p-2 tw-space-y-0.5">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="tw-flex tw-items-center tw-gap-3 tw-px-3 tw-py-2.5 tw-rounded-md tw-text-xs tw-font-medium tw-transition-colors"
                            :class="
                                isActive(item)
                                    ? 'primary-bg-color tw-bg-[#fcca19]/25 tw-text-gray-950 tw-font-bold'
                                    : 'tw-text-gray-700 hover:tw-bg-gray-50'
                            "
                        >
                            <i :class="[item.icon, 'tw-w-4 tw-text-center tw-text-gray-500']" />
                            <span>{{ item.label }}</span>
                        </Link>

                        <button
                            type="button"
                            class="tw-w-full tw-flex tw-items-center tw-gap-3 tw-px-3 tw-py-2.5 tw-rounded-md tw-text-xs tw-font-medium tw-text-red-600 hover:tw-bg-red-50 tw-transition-colors"
                            @click="logout"
                        >
                            <i class="fas fa-sign-out-alt tw-w-4 tw-text-center" />
                            <span>{{ t('Sign Out') }}</span>
                        </button>
                    </nav>
                </div>
            </aside>

            <!-- Main Account Content -->
            <div class="lg:tw-col-span-9 tw-min-w-0">
                <slot />
            </div>
        </div>
    </div>
</template>
