<script setup>
import { computed, reactive } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import StatusPill from '@storefront/Components/UI/StatusPill.vue';

const props = defineProps({
    wallet: { type: Object, default: () => ({ balance: 0 }) },
    methods: { type: Array, default: () => [] },
    withdrawals: { type: Array, default: () => [] },
    methodTypes: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const inputClass =
    'tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]';
const labelClass = 'tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1';
const buttonClass =
    'tw-px-5 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60';

const MOBILE_TYPES = ['bkash', 'nagad', 'rocket'];

const withdrawForm = useForm({
    withdrawal_method_id: props.methods.find((m) => m.is_default)?.id || props.methods[0]?.id || '',
    amount: '',
});

const details = reactive({ bank_name: '', account_name: '', account_number: '', email: '', phone: '', account_info: '' });
const methodForm = useForm({
    type: props.methodTypes[0]?.value || 'bank',
    details: {},
});

const isMobile = computed(() => MOBILE_TYPES.includes(methodForm.type));

function describeMethod(method) {
    const d = method.details || {};
    return d.account_number || d.email || d.phone || d.account_info || '';
}

function buildDetails() {
    if (methodForm.type === 'bank') {
        return { bank_name: details.bank_name, account_name: details.account_name, account_number: details.account_number };
    }
    if (methodForm.type === 'paypal') {
        return { email: details.email };
    }
    if (isMobile.value) {
        return { phone: details.phone };
    }
    return { account_info: details.account_info };
}

function submitMethod() {
    methodForm
        .transform((data) => ({ ...data, details: buildDetails() }))
        .post(route('account.affiliate.methods.store'), {
            preserveScroll: true,
            onSuccess: () => {
                Object.keys(details).forEach((key) => {
                    details[key] = '';
                });
            },
        });
}

function submitWithdrawal() {
    withdrawForm.post(route('account.affiliate.withdrawals.store'), {
        preserveScroll: true,
        onSuccess: () => withdrawForm.reset('amount'),
    });
}
</script>

<template>
    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 sm:tw-p-6 tw-space-y-6">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-2 tw-pb-3 tw-border-b tw-border-gray-100">
            <h2 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Commission Payouts') }}</h2>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Wallet balance') }}: <span class="tw-font-bold tw-text-emerald-700">{{ formatMoney(wallet.balance || 0) }}</span>
            </p>
        </div>

        <div class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-2 tw-gap-6">
            <form class="tw-space-y-3" @submit.prevent="submitWithdrawal">
                <h3 class="tw-text-sm tw-font-bold tw-text-gray-800">{{ t('Request Withdrawal') }}</h3>
                <p v-if="!methods.length" class="tw-text-xs tw-text-gray-500">{{ t('Add a payout method first.') }}</p>
                <template v-else>
                    <div>
                        <label :class="labelClass" for="aff-method">{{ t('Payout Method') }}</label>
                        <select id="aff-method" v-model="withdrawForm.withdrawal_method_id" :class="inputClass">
                            <option v-for="m in methods" :key="m.id" :value="m.id">
                                {{ m.type_label || m.type }} — {{ describeMethod(m) }}
                            </option>
                        </select>
                        <p v-if="withdrawForm.errors.withdrawal_method_id" class="tw-mt-1 tw-text-xs tw-text-red-600">
                            {{ withdrawForm.errors.withdrawal_method_id }}
                        </p>
                    </div>
                    <div>
                        <label :class="labelClass" for="aff-amount">{{ t('Amount') }}</label>
                        <input id="aff-amount" v-model="withdrawForm.amount" type="number" step="0.01" min="1" :class="inputClass" required />
                        <p v-if="withdrawForm.errors.amount" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ withdrawForm.errors.amount }}</p>
                    </div>
                    <button type="submit" :class="buttonClass" :disabled="withdrawForm.processing">{{ t('Request Withdrawal') }}</button>
                </template>
            </form>

            <form class="tw-space-y-3" @submit.prevent="submitMethod">
                <h3 class="tw-text-sm tw-font-bold tw-text-gray-800">{{ t('Add Payout Method') }}</h3>
                <div>
                    <label :class="labelClass" for="aff-type">{{ t('Method Type') }}</label>
                    <select id="aff-type" v-model="methodForm.type" :class="inputClass">
                        <option v-for="opt in methodTypes" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                </div>
                <template v-if="methodForm.type === 'bank'">
                    <input v-model="details.bank_name" :class="inputClass" :placeholder="t('Bank Name')" :aria-label="t('Bank Name')" required />
                    <input v-model="details.account_name" :class="inputClass" :placeholder="t('Account Holder Name')" :aria-label="t('Account Holder Name')" required />
                    <input v-model="details.account_number" :class="inputClass" :placeholder="t('Account Number')" :aria-label="t('Account Number')" required />
                </template>
                <input
                    v-else-if="methodForm.type === 'paypal'"
                    v-model="details.email"
                    type="email"
                    :class="inputClass"
                    :placeholder="t('PayPal Email')"
                    :aria-label="t('PayPal Email')"
                    required
                />
                <input v-else-if="isMobile" v-model="details.phone" :class="inputClass" :placeholder="t('Mobile Number')" :aria-label="t('Mobile Number')" required />
                <input v-else v-model="details.account_info" :class="inputClass" :placeholder="t('Account Details')" :aria-label="t('Account Details')" required />
                <p v-if="methodForm.errors.details || methodForm.errors.type" class="tw-text-xs tw-text-red-600">
                    {{ methodForm.errors.details || methodForm.errors.type }}
                </p>
                <button type="submit" :class="buttonClass" :disabled="methodForm.processing">{{ t('Save Method') }}</button>
            </form>
        </div>

        <div v-if="withdrawals.length" class="tw-overflow-x-auto">
            <table class="tw-w-full tw-text-xs tw-text-start">
                <thead class="tw-bg-gray-50 tw-text-gray-600">
                    <tr>
                        <th class="tw-px-4 tw-py-3">{{ t('Reference') }}</th>
                        <th class="tw-px-4 tw-py-3">{{ t('Method') }}</th>
                        <th class="tw-px-4 tw-py-3">{{ t('Date') }}</th>
                        <th class="tw-px-4 tw-py-3">{{ t('Status') }}</th>
                        <th class="tw-px-4 tw-py-3 tw-text-end">{{ t('Amount') }}</th>
                    </tr>
                </thead>
                <tbody class="tw-divide-y tw-divide-gray-100">
                    <tr v-for="w in withdrawals" :key="w.id">
                        <td class="tw-px-4 tw-py-3 tw-font-semibold">{{ w.number }}</td>
                        <td class="tw-px-4 tw-py-3">{{ w.method_type_label || w.method_type }}</td>
                        <td class="tw-px-4 tw-py-3 tw-text-gray-500">{{ formatDate(w.created_at) }}</td>
                        <td class="tw-px-4 tw-py-3">
                            <StatusPill :label="w.status_label || w.status" :color="w.status_color" />
                        </td>
                        <td class="tw-px-4 tw-py-3 tw-text-end tw-font-bold">{{ formatMoney(w.amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
