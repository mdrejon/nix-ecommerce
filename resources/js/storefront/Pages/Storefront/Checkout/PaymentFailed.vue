<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    orderNumber: { type: String, default: '' },
    message: { type: String, default: '' },
});

const { t } = useTrans();
</script>

<template>
    <Head :title="t('Payment Failed')" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0">
        <div class="tw-max-w-lg tw-mx-auto tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-8 tw-text-center tw-space-y-4">
            <div class="tw-w-14 tw-h-14 tw-mx-auto tw-rounded-full tw-bg-red-50 tw-text-red-600 tw-flex tw-items-center tw-justify-center">
                <i class="fas fa-times-circle tw-text-2xl" />
            </div>

            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Payment Failed') }}</h1>
            <p class="tw-text-xs tw-text-gray-600">
                {{ message || t('We could not complete your payment. Please try again or use another payment method.') }}
            </p>

            <div class="tw-flex tw-justify-center tw-gap-3 tw-pt-2">
                <a
                    v-if="orderNumber"
                    :href="route('payment.retry', orderNumber)"
                    class="tw-px-5 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                >
                    {{ t('Retry Payment') }}
                </a>
                <Link
                    :href="route('cart.index')"
                    class="tw-px-5 tw-py-2.5 tw-rounded tw-border tw-border-gray-300 tw-text-xs tw-font-semibold"
                >
                    {{ t('Return to Cart') }}
                </Link>
            </div>
        </div>
    </div>
</template>
