<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { useAsset } from '@shared/composables/useAsset';

const page = usePage();
const { asset } = useAsset();

const settings = computed(() => page.props.settings || {});
const siteName = computed(() => settings.value.site_name || 'NIX eCommerce');
const logoUrl = computed(
    () => settings.value.logos?.light_url || asset('themes/storefront/assets/img/nix-logo-light.svg'),
);
</script>

<template>
    <div class="nix-auth-layout tw-py-12 tw-px-4 tw-bg-gray-50">
        <Head>
            <meta head-key="robots" name="robots" content="noindex, nofollow" />
        </Head>
        <div class="tw-max-w-md tw-mx-auto tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-shadow-sm tw-p-6 sm:tw-p-8">
            <div class="tw-text-center tw-mb-6">
                <img :src="logoUrl" :alt="siteName" class="tw-h-9 tw-mx-auto tw-object-contain" />
            </div>

            <slot />
        </div>
    </div>
</template>
