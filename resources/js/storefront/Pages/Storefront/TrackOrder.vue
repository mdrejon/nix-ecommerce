<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDateTime } from '@shared/utils/format';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    order: { type: Object, default: null },
    not_found: { type: Boolean, default: false },
    filters: { type: Object, default: () => ({ number: '', contact: '' }) },
});

const { t } = useTrans();

const form = useForm({
    number: props.filters?.number || '',
    contact: props.filters?.contact || '',
});

function submit() {
    router.get(
        route('track-order'),
        { number: form.number.trim(), contact: form.contact.trim() },
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <SeoHead :title="t('Track Order')" :description="t('Track the delivery status of your order.')" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Track Order') }]" />

        <div class="tw-max-w-2xl tw-mx-auto tw-space-y-6">
            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-6 sm:tw-p-8 tw-space-y-4">
                <div class="tw-text-center tw-space-y-1">
                    <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900">{{ t('Track Your Order') }}</h1>
                    <p class="tw-text-xs tw-text-gray-500">
                        {{ t('Enter your order number along with the email or phone number used at checkout.') }}
                    </p>
                </div>

                <form class="tw-space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Order Number') }} *</label>
                        <input
                            v-model="form.number"
                            type="text"
                            required
                            placeholder="ORD-..."
                            class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                        />
                    </div>

                    <div>
                        <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Email or Phone') }} *</label>
                        <input
                            v-model="form.contact"
                            type="text"
                            required
                            :placeholder="t('Email or phone number')"
                            class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                        />
                    </div>

                    <button
                        type="submit"
                        class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
                    >
                        {{ t('Track Order') }}
                    </button>
                </form>

                <div v-if="not_found" class="tw-p-3.5 tw-rounded-lg tw-bg-red-50 tw-border tw-border-red-200 tw-text-xs tw-text-red-700 tw-text-center">
                    {{ t('No order found matching that order number and contact information.') }}
                </div>
            </div>

            <!-- Order Tracking Result -->
            <div v-if="order" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-6 tw-space-y-5">
                <div class="tw-flex tw-items-center tw-justify-between tw-pb-3 tw-border-b tw-border-gray-100">
                    <div>
                        <h2 class="tw-text-base tw-font-bold tw-text-gray-900">#{{ order.number }}</h2>
                        <p class="tw-text-xs tw-text-gray-500">{{ formatDateTime(order.placed_at) }}</p>
                    </div>
                    <span class="tw-px-3 py-1 tw-rounded-full tw-bg-gray-100 tw-text-xs tw-font-bold tw-text-gray-800">
                        {{ order.status?.name }}
                    </span>
                </div>

                <!-- Sub-order Shipments -->
                <div v-for="sub in order.sub_orders || []" :key="sub.number" class="tw-p-3.5 tw-rounded-lg tw-bg-gray-50 tw-text-xs tw-space-y-1.5">
                    <div class="tw-flex tw-items-center tw-justify-between">
                        <span class="tw-font-bold text-gray-800">{{ sub.vendor }} ({{ sub.number }})</span>
                        <span class="tw-font-semibold tw-text-amber-700">{{ sub.status }}</span>
                    </div>
                    <div v-for="sh in sub.shipments || []" :key="sh.tracking_number" class="tw-text-gray-600">
                        <span>{{ sh.provider_name }} &mdash; {{ sh.tracking_number }}</span>
                        <a v-if="sh.tracking_url" :href="sh.tracking_url" target="_blank" class="tw-ms-2 tw-text-amber-700 hover:tw-underline">
                            {{ t('Track Shipment') }}
                        </a>
                    </div>
                </div>

                <!-- Status Timeline -->
                <div v-if="order.timeline?.length" class="tw-space-y-3">
                    <h3 class="tw-text-xs tw-font-bold tw-text-gray-700 tw-uppercase">{{ t('Status Timeline') }}</h3>
                    <ol class="tw-border-s-2 tw-border-[#fcca19] tw-ps-4 tw-space-y-3">
                        <li v-for="(step, idx) in order.timeline" :key="idx" class="tw-text-xs">
                            <p class="tw-font-bold tw-text-gray-900">{{ step.to || step.from }}</p>
                            <p v-if="step.note" class="tw-text-gray-600">{{ step.note }}</p>
                            <p class="tw-text-[11px] tw-text-gray-400">{{ formatDateTime(step.at) }}</p>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</template>
