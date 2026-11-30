<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDateTime } from '@shared/utils/format';
import Pagination from '@storefront/Components/UI/Pagination.vue';

const props = defineProps({
    wallet: { type: Object, required: true },
    transactions: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const rows = computed(() => props.transactions?.data || []);
</script>

<template>
    <Head :title="t('My Wallet')" />

    <div class="tw-space-y-5">
        <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-4">
            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5">
                <p class="tw-text-xs tw-text-gray-500">{{ t('Available Balance') }}</p>
                <p class="tw-text-3xl tw-font-bold tw-text-emerald-700 tw-mt-1">
                    {{ formatMoney(wallet.balance || 0) }}
                </p>
            </div>
            <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5">
                <p class="tw-text-xs tw-text-gray-500">{{ t('Pending Balance') }}</p>
                <p class="tw-text-2xl tw-font-bold tw-text-amber-600 tw-mt-1">
                    {{ formatMoney(wallet.pending_balance || 0) }}
                </p>
            </div>
        </div>

        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
            <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
                <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Wallet Transactions') }}</h1>
            </div>

            <div v-if="rows.length === 0" class="tw-p-10 tw-text-center tw-text-xs tw-text-gray-500">
                {{ t('No transactions yet.') }}
            </div>

            <div v-else class="tw-overflow-x-auto">
                <table class="tw-w-full tw-text-xs tw-text-start">
                    <thead class="tw-bg-gray-50 tw-text-gray-600">
                        <tr>
                            <th class="tw-px-5 tw-py-3">{{ t('Reference') }}</th>
                            <th class="tw-px-5 tw-py-3">{{ t('Type') }}</th>
                            <th class="tw-px-5 tw-py-3">{{ t('Description') }}</th>
                            <th class="tw-px-5 tw-py-3">{{ t('Date') }}</th>
                            <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="tw-divide-y tw-divide-gray-100">
                        <tr v-for="tx in rows" :key="tx.id">
                            <td class="tw-px-5 tw-py-3 tw-font-semibold">{{ tx.number || `#${tx.id}` }}</td>
                            <td class="tw-px-5 tw-py-3">{{ tx.type_label || tx.type }}</td>
                            <td class="tw-px-5 tw-py-3 tw-text-gray-600">{{ tx.description || '-' }}</td>
                            <td class="tw-px-5 tw-py-3 tw-text-gray-500">{{ formatDateTime(tx.created_at) }}</td>
                            <td
                                class="tw-px-5 tw-py-3 tw-text-end tw-font-bold"
                                :class="tx.direction === 'credit' ? 'tw-text-emerald-700' : 'tw-text-red-600'"
                            >
                                {{ tx.direction === 'credit' ? '+' : '-' }}{{ formatMoney(tx.amount) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="tw-p-4">
                <Pagination :paginator="transactions" />
            </div>
        </div>
    </div>
</template>
