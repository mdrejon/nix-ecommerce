<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Modal from '@storefront/Components/UI/Modal.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import StatusPill from '@storefront/Components/UI/StatusPill.vue';

const props = defineProps({
    refunds: { type: Object, required: true },
    reasons: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const modalOpen = ref(false);
const rows = computed(() => props.refunds?.data || []);

const form = useForm({
    order_item_id: '',
    qty: 1,
    refund_reason_id: props.reasons?.[0]?.id || '',
    details: '',
});

function submit() {
    form.post(route('account.refunds.store'), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            form.reset('order_item_id', 'details');
        },
    });
}
</script>

<template>
    <Head :title="t('Refund Requests')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
        <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100 tw-flex tw-items-center tw-justify-between">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('My Refund Requests') }}</h1>
            <button
                type="button"
                class="tw-px-3.5 tw-py-1.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                @click="modalOpen = true"
            >
                + {{ t('Request Refund') }}
            </button>
        </div>

        <div v-if="rows.length === 0" class="tw-p-10 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No refund requests submitted.') }}
        </div>

        <div v-else class="tw-overflow-x-auto">
            <table class="tw-w-full tw-text-xs tw-text-start">
                <thead class="tw-bg-gray-50 tw-text-gray-600">
                    <tr>
                        <th class="tw-px-5 tw-py-3">{{ t('Refund #') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Order / Item') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Reason') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Status') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Date') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Amount') }}</th>
                    </tr>
                </thead>
                <tbody class="tw-divide-y tw-divide-gray-100">
                    <tr v-for="refRow in rows" :key="refRow.id">
                        <td class="tw-px-5 tw-py-3 tw-font-bold">
                            <Link :href="route('account.refunds.show', refRow.number)" class="tw-text-gray-900 hover:tw-underline">
                                {{ refRow.number }}
                            </Link>
                        </td>
                        <td class="tw-px-5 tw-py-3">
                            <p class="tw-font-semibold tw-text-gray-900">{{ refRow.order_item?.product_name }}</p>
                            <p class="tw-text-[11px] tw-text-gray-400">#{{ refRow.order?.number }} &bull; {{ t('Qty') }} {{ refRow.qty }}</p>
                        </td>
                        <td class="tw-px-5 tw-py-3 tw-text-gray-600">{{ refRow.reason?.name || '-' }}</td>
                        <td class="tw-px-5 tw-py-3">
                            <StatusPill :label="refRow.status_label || refRow.status" :color="refRow.status_color" />
                        </td>
                        <td class="tw-px-5 tw-py-3 tw-text-gray-500">{{ formatDate(refRow.created_at) }}</td>
                        <td class="tw-px-5 tw-py-3 tw-text-end tw-font-bold">{{ formatMoney(refRow.amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="tw-p-4">
            <Pagination :paginator="refunds" />
        </div>

        <Modal v-model:show="modalOpen" :title="t('Request Refund')">
            <form class="tw-space-y-3" @submit.prevent="submit">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Order Item ID') }} *</label>
                    <input v-model="form.order_item_id" type="number" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                    <p v-if="form.errors.order_item_id" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.order_item_id }}</p>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Quantity') }} *</label>
                    <input v-model="form.qty" type="number" min="1" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>
                <div v-if="reasons.length">
                    <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Reason') }}</label>
                    <select v-model="form.refund_reason_id" class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white">
                        <option v-for="r in reasons" :key="r.id" :value="r.id">{{ r.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Details') }}</label>
                    <textarea v-model="form.details" rows="3" class="tw-w-full tw-p-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>
                <div class="tw-flex tw-justify-end tw-gap-2 pt-2">
                    <button type="button" class="tw-px-4 tw-py-2 tw-rounded tw-border tw-text-xs" @click="modalOpen = false">{{ t('Cancel') }}</button>
                    <button type="submit" :disabled="form.processing" class="tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-xs tw-font-bold">
                        {{ t('Submit') }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
