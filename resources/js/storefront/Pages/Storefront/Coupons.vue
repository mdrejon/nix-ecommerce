<script setup>
import { computed, ref } from 'vue';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import { formatDate } from '@shared/utils/format';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    coupons: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const toast = useToast();

const copiedCode = ref(null);
const rows = computed(() => props.coupons?.data || []);

async function copyCode(code) {
    try {
        await navigator.clipboard.writeText(code);
        copiedCode.value = code;
        toast.success(`${t('Copied coupon code')}: ${code}`);
        setTimeout(() => {
            if (copiedCode.value === code) {
                copiedCode.value = null;
            }
        }, 2000);
    } catch {
        toast.info(`${t('Coupon code')}: ${code}`);
    }
}
</script>

<template>
    <SeoHead :title="t('Available Coupons')" :description="t('Grab the latest discount coupons and save on your next order.')" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Coupons') }]" />

        <div>
            <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900">{{ t('Available Coupons & Vouchers') }}</h1>
            <p class="tw-text-xs tw-text-gray-500 tw-mt-1">
                {{ t('Copy a promo code below and apply it at cart or checkout.') }}
            </p>
        </div>

        <div v-if="rows.length === 0" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-12 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No active public coupons available right now.') }}
        </div>

        <div v-else class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 lg:tw-grid-cols-3 tw-gap-4">
            <div
                v-for="coupon in rows"
                :key="coupon.id"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-overflow-hidden tw-flex tw-flex-col tw-justify-between"
            >
                <div class="tw-p-5 tw-space-y-2">
                    <div class="tw-flex tw-items-center tw-justify-between tw-gap-2">
                        <span class="tw-px-2.5 py-0.5 tw-rounded-full primary-bg-color tw-bg-[#fcca19]/30 tw-text-gray-900 tw-text-xs tw-font-bold">
                            <template v-if="coupon.discount_type === 'percentage'">
                                {{ coupon.discount_amount }}% {{ t('OFF') }}
                            </template>
                            <template v-else>
                                {{ formatMoney(coupon.discount_amount) }} {{ t('OFF') }}
                            </template>
                        </span>
                        <span v-if="coupon.vendor_name" class="tw-text-[11px] tw-text-gray-500">
                            {{ coupon.vendor_name }}
                        </span>
                    </div>

                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900">{{ coupon.name }}</h2>
                    <p v-if="coupon.description" class="tw-text-xs tw-text-gray-600">{{ coupon.description }}</p>

                    <div class="tw-text-[11px] tw-text-gray-500 tw-space-y-0.5 tw-pt-1">
                        <p v-if="coupon.min_spend">{{ t('Min spend') }}: {{ formatMoney(coupon.min_spend) }}</p>
                        <p v-if="coupon.ends_at">{{ t('Valid until') }}: {{ formatDate(coupon.ends_at) }}</p>
                    </div>
                </div>

                <div class="tw-bg-gray-50 tw-px-5 tw-py-3 tw-border-t tw-border-dashed tw-border-gray-300 tw-flex tw-items-center tw-justify-between tw-gap-3">
                    <code class="tw-text-sm tw-font-extrabold tw-tracking-wider tw-text-gray-900">{{ coupon.code }}</code>
                    <button
                        type="button"
                        class="tw-px-3.5 tw-py-1.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold hover:tw-brightness-95"
                        @click="copyCode(coupon.code)"
                    >
                        {{ copiedCode === coupon.code ? t('Copied!') : t('Copy Code') }}
                    </button>
                </div>
            </div>
        </div>

        <Pagination :paginator="coupons" />
    </div>
</template>
