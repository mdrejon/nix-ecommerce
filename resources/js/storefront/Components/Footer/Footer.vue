<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';
import Newsletter from './Newsletter.vue';
import FooterLinks from './FooterLinks.vue';

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();

const settings = computed(() => page.props.settings || {});
const siteName = computed(() => settings.value.site_name || 'NIX eCommerce');
const logoDarkUrl = computed(
    () => settings.value.logos?.dark_url || asset('themes/storefront/assets/img/nix-logo-dark.svg'),
);

const menus = computed(() => page.props.menus || {});

const footerCol1 = computed(() => {
    const items = menus.value.footer_1 || [];
    if (items.length > 0) {
        return items;
    }
    return [
        { id: 'f1-1', label: t('About Us'), url: '/page/about-us' },
        { id: 'f1-2', label: t('Track Order'), url: route('track-order') },
        { id: 'f1-3', label: t('Be a seller'), url: route('seller.signup') },
    ];
});

const footerCol2 = computed(() => {
    const items = menus.value.footer_2 || [];
    if (items.length > 0) {
        return items;
    }
    return [
        { id: 'f2-1', label: t('My Account'), url: route('account.dashboard') },
        { id: 'f2-2', label: t('Shopping Cart'), url: route('cart.index') },
        { id: 'f2-3', label: t('Compare'), url: route('compare.index') },
    ];
});

const footerCol3 = computed(() => {
    const items = menus.value.footer_3 || [];
    if (items.length > 0) {
        return items;
    }
    return [
        { id: 'f3-1', label: t('Coupons'), url: route('coupons.index') },
        { id: 'f3-2', label: t('Categories'), url: route('categories.index') },
        { id: 'f3-3', label: t('Shop'), url: route('search.products') },
    ];
});

const socialPlatforms = [
    { key: 'facebook', icon: 'themes/storefront/modules/cms/footer/svg/facebook.svg', label: 'Facebook' },
    { key: 'instagram', icon: 'themes/storefront/modules/cms/footer/svg/instagram.svg', label: 'Instagram' },
    { key: 'youtube', icon: 'themes/storefront/modules/cms/footer/svg/youtube.svg', label: 'YouTube' },
    { key: 'whatsapp', icon: 'themes/storefront/modules/cms/footer/svg/whatsapp.svg', label: 'WhatsApp' },
    { key: 'twitter', icon: 'themes/storefront/modules/cms/footer/svg/twitter.svg', label: 'Twitter' },
    { key: 'linkedin', icon: 'themes/storefront/modules/cms/footer/svg/linkedin.svg', label: 'LinkedIn' },
];

const activeSocials = computed(() => {
    const links = settings.value.social_links || {};
    return socialPlatforms
        .filter((item) => Boolean(links[item.key]))
        .map((item) => ({ ...item, url: links[item.key] }));
});
</script>

<template>
    <footer class="tw-bg-[#2c2c2c] tw-text-gray-300 tw-mt-12">
        <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-12">
            <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 lg:tw-grid-cols-12 tw-gap-8">
                <!-- Brand & Contact -->
                <div class="lg:tw-col-span-4 tw-space-y-4">
                    <Link :href="route('home')" class="tw-inline-block">
                        <img
                            :src="logoDarkUrl"
                            :alt="siteName"
                            class="tw-h-10 tw-w-auto tw-object-contain"
                            loading="lazy"
                            decoding="async"
                        />
                    </Link>

                    <div class="tw-space-y-2 tw-text-xs tw-text-gray-300">
                        <p v-if="settings.contact?.address" class="tw-flex tw-items-start tw-gap-2.5">
                            <i class="fas fa-map-marker-alt tw-text-[#fcca19] tw-mt-0.5" />
                            <span>{{ settings.contact.address }}</span>
                        </p>
                        <p v-if="settings.contact?.phone" class="tw-flex tw-items-center tw-gap-2.5">
                            <i class="fas fa-phone-alt tw-text-[#fcca19]" />
                            <a :href="`tel:${settings.contact.phone}`" class="hover:tw-text-white">
                                {{ settings.contact.phone }}
                            </a>
                        </p>
                        <p v-if="settings.contact?.email" class="tw-flex tw-items-center tw-gap-2.5">
                            <i class="fas fa-envelope tw-text-[#fcca19]" />
                            <a :href="`mailto:${settings.contact.email}`" class="hover:tw-text-white">
                                {{ settings.contact.email }}
                            </a>
                        </p>
                    </div>

                    <div v-if="activeSocials.length" class="tw-flex tw-items-center tw-gap-3 tw-pt-2">
                        <a
                            v-for="social in activeSocials"
                            :key="social.key"
                            :href="social.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="social.label"
                            class="tw-w-8 tw-h-8 tw-rounded-full tw-bg-white/10 hover:tw-bg-[#fcca19] tw-flex tw-items-center tw-justify-center tw-transition"
                        >
                            <img :src="asset(social.icon)" :alt="social.label" class="tw-w-4 tw-h-4" loading="lazy" decoding="async" />
                        </a>
                    </div>
                </div>

                <!-- Menu Columns -->
                <div class="lg:tw-col-span-2">
                    <FooterLinks :title="t('Information')" :items="footerCol1" />
                </div>
                <div class="lg:tw-col-span-2">
                    <FooterLinks :title="t('Customer Care')" :items="footerCol2" />
                </div>
                <div class="lg:tw-col-span-2">
                    <FooterLinks :title="t('Discover')" :items="footerCol3" />
                </div>

                <!-- Newsletter -->
                <div class="md:tw-col-span-2 lg:tw-col-span-2">
                    <Newsletter />
                </div>
            </div>
        </div>

        <div class="tw-border-t tw-border-white/10">
            <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-4 tw-flex tw-flex-col sm:tw-flex-row tw-items-center tw-justify-between tw-gap-2 tw-text-xs tw-text-gray-400">
                <p>&copy; {{ new Date().getFullYear() }} {{ siteName }}. {{ t('All rights reserved.') }}</p>
            </div>
        </div>
    </footer>
</template>
