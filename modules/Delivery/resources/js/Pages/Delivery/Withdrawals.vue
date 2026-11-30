<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';

const props = defineProps({
    wallet: { type: Object, required: true },
    withdrawals: { type: Object, required: true },
    methods: { type: Array, default: () => [] },
    transactions: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ method_types: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const withdrawForm = useForm({
    withdrawal_method_id: props.methods.find((m) => m.is_default)?.id || props.methods[0]?.id || '',
    amount: 0,
});

const methodDetails = reactive({ account_info: '', phone: '' });
const methodForm = useForm({
    type: props.options?.method_types?.[0]?.value || 'bkash',
    details: {},
    is_default: true,
});

const methodOptions = computed(() =>
    props.methods.map((m) => ({
        value: m.id,
        label: `${m.type_label || m.type} (${m.details?.phone || m.details?.account_info || m.details?.account_number || ''})`,
    })),
);

function submitWithdraw() {
    withdrawForm.post(route('delivery.withdrawals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            withdrawForm.amount = 0;
        },
    });
}

function submitMethod() {
    methodForm.details = methodDetails.phone ? { phone: methodDetails.phone } : { account_info: methodDetails.account_info };
    methodForm.post(route('delivery.withdrawals.methods.store'), {
        preserveScroll: true,
        onSuccess: () => {
            methodDetails.phone = '';
            methodDetails.account_info = '';
        },
    });
}
</script>

<template>
    <Head :title="t('Delivery Earnings & Withdrawals')" />

    <div>
        <PageHeader
            :title="t('Earnings & Withdrawals')"
            :breadcrumbs="[{ label: t('Deliveries'), url: route('delivery.index') }, { label: t('Withdrawals') }]"
        >
            <template #actions>
                <Link :href="route('delivery.index')" class="btn btn-sm btn-outline-secondary">{{ t('Back to Deliveries') }}</Link>
            </template>
        </PageHeader>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-4">
                <div class="card mb-0 border-start border-4 border-success">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Available Wallet') }}</div>
                        <div class="fs-5 fw-bold text-success">{{ formatMoney(wallet.balance || 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card mb-0 border-start border-4 border-warning">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Pending Balance') }}</div>
                        <div class="fs-5 fw-bold text-warning">{{ formatMoney(wallet.pending_balance || 0) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-5">
                <Card v-if="methods.length" :title="t('Request Payout')" class="mb-3">
                    <form @submit.prevent="submitWithdraw">
                        <SelectInput
                            v-model="withdrawForm.withdrawal_method_id"
                            :label="t('Payout Method')"
                            :options="methodOptions"
                            :error="withdrawForm.errors.withdrawal_method_id"
                            required
                        />
                        <TextInput
                            v-model.number="withdrawForm.amount"
                            type="number"
                            step="0.01"
                            min="1"
                            :label="t('Amount')"
                            :error="withdrawForm.errors.amount"
                            required
                        />
                        <button type="submit" class="btn btn-primary btn-sm mt-2" :disabled="withdrawForm.processing">
                            {{ t('Request Withdrawal') }}
                        </button>
                    </form>
                </Card>

                <Card :title="t('Add Payout Method')">
                    <form @submit.prevent="submitMethod">
                        <SelectInput v-model="methodForm.type" :label="t('Type')" :options="options.method_types || []" required />
                        <TextInput
                            v-if="['bkash', 'nagad', 'rocket'].includes(methodForm.type)"
                            v-model="methodDetails.phone"
                            :label="t('Mobile Number')"
                            required
                        />
                        <TextInput v-else v-model="methodDetails.account_info" :label="t('Account / Email / IBAN')" required />
                        <button type="submit" class="btn btn-outline-primary btn-sm mt-2" :disabled="methodForm.processing">
                            {{ t('Save Method') }}
                        </button>
                    </form>
                </Card>
            </div>

            <div class="col-lg-7">
                <Card :title="t('Withdrawal Requests')" class="mb-3">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Ref #') }}</th>
                                    <th>{{ t('Amount') }}</th>
                                    <th>{{ t('Status') }}</th>
                                    <th>{{ t('Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="w in withdrawals.data || []" :key="w.id">
                                    <td><code>{{ w.number }}</code></td>
                                    <td class="fw-semibold">{{ formatMoney(w.amount) }}</td>
                                    <td><StatusBadge :value="w.status" :label="w.status_label" :color="w.status_color || 'secondary'" /></td>
                                    <td class="text-muted">{{ w.created_at ? new Date(w.created_at).toLocaleDateString() : '-' }}</td>
                                </tr>
                                <tr v-if="!(withdrawals.data || []).length">
                                    <td colspan="4" class="text-center text-muted py-3">{{ t('No withdrawal requests yet.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
