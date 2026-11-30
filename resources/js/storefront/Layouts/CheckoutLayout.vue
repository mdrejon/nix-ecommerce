<script setup>
import { computed, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import FlashToasts from '@shared/components/FlashToasts.vue';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();

const direction = computed(() => page.props.direction || 'ltr');
const settings = computed(() => page.props.settings || {});
const siteName = computed(() => settings.value.site_name || 'NIX eCommerce');
const logoUrl = computed(
    () => settings.value.logos?.light_url || asset('themes/storefront/assets/img/nix-logo-light.svg'),
);

watch(
    direction,
    (dir) => {
        if (typeof document !== 'undefined') {
            document.documentElement.setAttribute('dir', dir);
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="nix-checkout-layout tw-min-h-screen tw-flex tw-flex-col tw-bg-gray-50" :dir="direction">
        <Head>
            <meta head-key="robots" name="robots" content="noindex, nofollow" />
        </Head>
        <FlashToasts />

        <header class="tw-bg-white tw-border-b tw-border-gray-200">
            <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-h-16 tw-flex tw-items-center tw-justify-between">
                <Link :href="route('home')" class="tw-inline-block">
                    <img :src="logoUrl" :alt="siteName" class="tw-h-9 tw-w-auto tw-object-contain" />
                </Link>

                <div class="tw-flex tw-items-center tw-gap-4 tw-text-xs tw-font-medium">
                    <span class="tw-hidden sm:inline-flex tw-items-center tw-gap-1.5 tw-text-emerald-700">
                        <i class="fas fa-lock" />
                        <span>{{ t('Secure Checkout') }}</span>
                    </span>
                    <Link :href="route('cart.index')" class="tw-text-gray-700 hover:tw-text-gray-950">
                        <i class="fas fa-arrow-left tw-me-1 rtl:tw-rotate-180" />
                        {{ t('Back to Cart') }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="tw-flex-1 tw-py-8">
            <slot />
        </main>

        <footer class="tw-bg-white tw-border-t tw-border-gray-200 tw-py-4 tw-text-center tw-text-xs tw-text-gray-500">
            &copy; {{ new Date().getFullYear() }} {{ siteName }}
        </footer>
    </div>
</template>
