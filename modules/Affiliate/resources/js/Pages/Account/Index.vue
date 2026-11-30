<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import { formatDate } from '@shared/utils/format';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import StatusPill from '@storefront/Components/UI/StatusPill.vue';
import AffiliatePayouts from '@modules/Affiliate/resources/js/Components/AffiliatePayouts.vue';

const props = defineProps({
    affiliate: { type: Object, default: null },
    stats: { type: Object, default: () => ({}) },
    wallet: { type: Object, default: () => ({ balance: 0 }) },
    referrals: { type: [Object, Array], default: () => [] },
    methods: { type: Array, default: () => [] },
    withdrawals: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ method_types: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const toast = useToast();

const status = computed(() => props.affiliate?.status?.value || null);
const isActive = computed(() => status.value === 'active');
const referralRows = computed(() => (Array.isArray(props.referrals) ? props.referrals : props.referrals?.data || []));
const copied = ref(false);

const applyForm = useForm({ code: '' });

function apply() {
    applyForm
        .transform((data) => ({ code: data.code?.trim() || null }))
        .post(route('account.affiliate.apply'), { preserveScroll: true });
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(props.affiliate.referral_url);
        copied.value = true;
        toast.success(t('Referral link copied.'));
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        copied.value = false;
    }
}

const statCards = computed(() => [
    { label: t('Link Clicks'), value: props.stats.clicks ?? 0, money: false },
    { label: t('Referred Orders'), value: props.stats.referrals ?? 0, money: false },
    { label: t('Pending Commission'), value: props.stats.pending_commission ?? 0, money: true, color: 'tw-text-amber-600' },
    { label: t('Paid Commission'), value: props.stats.paid_commission ?? 0, money: true, color: 'tw-text-emerald-700' },
]);
</script>

<template>
    <Head :title="t('Affiliate Program')" />

    <div class="tw-space-y-5">
        <div v-if="!affiliate" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-6 tw-space-y-4">
            <div>
                <h1 class="tw-text-lg tw-font-bold tw-text-gray-900">{{ t('Join our Affiliate Program') }}</h1>
                <p class="tw-text-sm tw-text-gray-600 tw-mt-1">
                    {{ t('Share your referral link and earn a commission on every order placed through it.') }}
                </p>
            </div>
            <form class="tw-flex tw-flex-col sm:tw-flex-row tw-gap-3 tw-max-w-xl" @submit.prevent="apply">
                <div class="tw-flex-1">
                    <label for="aff-code" class="tw-sr-only">{{ t('Preferred code') }}</label>
                    <input
                        id="aff-code"
                        v-model="applyForm.code"
                        type="text"
                        maxlength="30"
                        :placeholder="t('Preferred code (optional)')"
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                    />
                    <p v-if="applyForm.errors.code" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ applyForm.errors.code }}</p>
                </div>
                <button
                    type="submit"
                    :disabled="applyForm.processing"
                    class="tw-px-6 tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60"
                >
                    {{ t('Apply Now') }}
                </button>
            </form>
        </div>

        <template v-else>
            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 sm:tw-p-6 tw-space-y-4">
                <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
                    <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Affiliate Program') }}</h1>
                    <StatusPill :label="affiliate.status?.label" :color="affiliate.status?.color" />
                </div>

                <p v-if="status === 'pending'" class="tw-text-sm tw-text-amber-700 tw-bg-amber-50 tw-rounded tw-p-3">
                    {{ t('Your application is under review. You will be able to earn commission once it is approved.') }}
                </p>
                <p v-else-if="!isActive" class="tw-text-sm tw-text-red-700 tw-bg-red-50 tw-rounded tw-p-3">
                    {{ t('Your affiliate account is not active. Please contact support for details.') }}
                </p>

                <div>
                    <label for="aff-link" class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Your referral link') }}</label>
                    <div class="tw-flex tw-gap-2">
                        <input
                            id="aff-link"
                            :value="affiliate.referral_url"
                            readonly
                            class="tw-flex-1 tw-min-w-0 tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-200 tw-bg-gray-50 tw-rounded"
                            @focus="$event.target.select()"
                        />
                        <button
                            type="button"
                            class="tw-px-4 tw-h-10 tw-rounded-md tw-border tw-border-gray-300 tw-text-sm tw-font-semibold hover:tw-bg-gray-50"
                            @click="copyLink"
                        >
                            <i :class="copied ? 'fas fa-check' : 'far fa-copy'" class="tw-me-1" />{{ copied ? t('Copied') : t('Copy') }}
                        </button>
                    </div>
                    <p class="tw-text-xs tw-text-gray-500 tw-mt-1">
                        {{ t('Code') }}: <span class="tw-font-mono tw-font-semibold">{{ affiliate.code }}</span>
                        <template v-if="affiliate.commission_rate !== null && affiliate.commission_rate !== undefined">
                            · {{ t('Commission') }}: {{ affiliate.commission_rate }}%
                        </template>
                    </p>
                </div>
            </div>

            <div class="tw-grid tw-grid-cols-2 lg:tw-grid-cols-4 tw-gap-4">
                <div v-for="card in statCards" :key="card.label" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-4">
                    <p class="tw-text-xs tw-text-gray-500">{{ card.label }}</p>
                    <p class="tw-text-xl tw-font-bold tw-mt-1" :class="card.color || 'tw-text-gray-900'">
                        {{ card.money ? formatMoney(card.value) : card.value }}
                    </p>
                </div>
            </div>

            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
                <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Referred Orders') }}</h2>
                </div>
                <div v-if="!referralRows.length" class="tw-p-10 tw-text-center tw-text-xs tw-text-gray-500">
                    {{ t('No referred orders yet. Share your link to start earning.') }}
                </div>
                <div v-else class="tw-overflow-x-auto">
                    <table class="tw-w-full tw-text-xs tw-text-start">
                        <thead class="tw-bg-gray-50 tw-text-gray-600">
                            <tr>
                                <th class="tw-px-5 tw-py-3">{{ t('Order') }}</th>
                                <th class="tw-px-5 tw-py-3">{{ t('Date') }}</th>
                                <th class="tw-px-5 tw-py-3">{{ t('Status') }}</th>
                                <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Order Amount') }}</th>
                                <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Commission') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tw-divide-y tw-divide-gray-100">
                            <tr v-for="ref in referralRows" :key="ref.id">
                                <td class="tw-px-5 tw-py-3 tw-font-semibold">{{ ref.order?.number || `#${ref.order_id}` }}</td>
                                <td class="tw-px-5 tw-py-3 tw-text-gray-500">{{ formatDate(ref.created_at) }}</td>
                                <td class="tw-px-5 tw-py-3"><StatusPill :label="ref.status?.label" :color="ref.status?.color" /></td>
                                <td class="tw-px-5 tw-py-3 tw-text-end">{{ formatMoney(ref.order_amount) }}</td>
                                <td class="tw-px-5 tw-py-3 tw-text-end tw-font-bold tw-text-emerald-700">{{ formatMoney(ref.commission) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="!Array.isArray(referrals)" class="tw-p-4">
                    <Pagination :paginator="referrals" />
                </div>
            </div>

            <AffiliatePayouts
                v-if="isActive"
                :wallet="wallet"
                :methods="methods"
                :withdrawals="withdrawals"
                :method-types="options.method_types || []"
            />
        </template>
    </div>
</template>
