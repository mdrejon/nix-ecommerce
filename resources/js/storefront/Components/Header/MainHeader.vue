<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';
import { useUiStore } from '@storefront/stores/ui';
import SearchBox from './SearchBox.vue';
import HeaderActions from './HeaderActions.vue';

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();
const ui = useUiStore();

const settings = computed(() => page.props.settings || {});
const siteName = computed(() => settings.value.site_name || 'NIX eCommerce');
const logoUrl = computed(
    () => settings.value.logos?.light_url || asset('themes/storefront/assets/img/nix-logo-light.svg'),
);
</script>

<template>
    <div id="site-header" class="tw-bg-white tw-border-b tw-border-gray-100">
        <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-3 md:tw-py-4">
            <div class="tw-flex tw-items-center tw-justify-between tw-gap-3 md:tw-gap-6">
                <!-- Mobile burger + Logo -->
                <div class="tw-flex tw-items-center tw-gap-3 tw-shrink-0">
                    <button
                        type="button"
                        class="md:tw-hidden tw-p-2 -tw-ms-2 tw-text-gray-700 hover:tw-text-gray-900 focus:tw-outline-none"
                        :aria-label="t('Open menu')"
                        @click="ui.openMobileNav()"
                    >
                        <i class="fas fa-bars tw-text-lg" />
                    </button>

                    <Link :href="route('home')" class="tw-block">
                        <img
                            :src="logoUrl"
                            :alt="siteName"
                            class="tw-h-9 md:tw-h-11 tw-w-auto tw-object-contain"
                        />
                    </Link>
                </div>

                <!-- Desktop Search Box -->
                <div class="tw-hidden md:tw-block tw-flex-1 tw-max-w-2xl">
                    <SearchBox />
                </div>

                <!-- Account / Wishlist / Cart -->
                <div class="tw-shrink-0">
                    <HeaderActions />
                </div>
            </div>

            <!-- Mobile Search Box -->
            <div class="tw-mt-3 md:tw-hidden">
                <SearchBox />
            </div>
        </div>
    </div>
</template>
