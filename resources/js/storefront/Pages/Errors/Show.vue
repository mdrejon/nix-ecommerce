<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
});

const { t } = useTrans();

const copy = computed(() => {
    switch (props.status) {
        case 403:
            return {
                title: t('Access Denied'),
                message: t('You do not have permission to access this page.'),
            };
        case 404:
            return {
                title: t('Page Not Found'),
                message: t('Sorry, we could not find the page you are looking for.'),
            };
        case 419:
            return {
                title: t('Session Expired'),
                message: t('Your session has expired. Please reload and try again.'),
            };
        case 503:
            return {
                title: t('Under Maintenance'),
                message: t('Our store is temporarily down for maintenance. We will be back soon.'),
            };
        default:
            return {
                title: t('Something Went Wrong'),
                message: t('We encountered an unexpected error. Please try again later.'),
            };
    }
});
</script>

<template>
    <div class="tw-min-h-screen tw-flex tw-items-center tw-justify-center tw-bg-gray-50 tw-px-4 tw-py-12">
        <SeoHead :title="`${status} - ${copy.title}`" noindex />
        <div class="tw-max-w-md tw-w-full tw-bg-white tw-rounded-lg tw-shadow-md tw-p-8 tw-text-center tw-border tw-border-gray-100">
            <p class="tw-text-6xl tw-font-extrabold tw-text-[#fcca19] tw-mb-2">{{ status }}</p>
            <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900 tw-mb-2">{{ copy.title }}</h1>
            <p class="tw-text-sm tw-text-gray-600 tw-mb-6">{{ copy.message }}</p>
            <div class="tw-flex tw-items-center tw-justify-center tw-gap-3">
                <Link
                    :href="route('home')"
                    class="tw-inline-flex tw-items-center tw-justify-center tw-px-5 tw-py-2.5 tw-rounded tw-bg-[#fcca19] tw-text-[#2c2c2c] tw-font-semibold tw-text-sm hover:tw-opacity-90"
                >
                    {{ t('Back to Home') }}
                </Link>
                <Link
                    :href="route('search.products')"
                    class="tw-inline-flex tw-items-center tw-justify-center tw-px-5 tw-py-2.5 tw-rounded tw-border tw-border-gray-300 tw-text-gray-700 tw-font-medium tw-text-sm hover:tw-bg-gray-50"
                >
                    {{ t('Browse Products') }}
                </Link>
            </div>
        </div>
    </div>
</template>
