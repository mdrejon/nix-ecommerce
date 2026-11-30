<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

useLegacyStyles(['themes/panel/dist/css/withdrawal.min.css']);

const props = defineProps({
    wallet: { type: Object, required: true },
    methods: { type: [Array, Object], default: () => [] },
    settings: { type: Object, default: () => ({ min_amount: 50, fee_type: 'fixed', fee: 0 }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const methodList = computed(() => (Array.isArray(props.methods) ? props.methods : props.methods?.data || []));
const defaultMethod = computed(() => methodList.value.find((m) => m.is_default) || methodList.value[0] || null);

const methodOptions = computed(() =>
    methodList.value.map((m) => {
        const hint = m.details?.account_number || m.details?.phone || m.details?.email || m.details?.label || '';
        return {
            value: m.id,
            label: `${m.type_label || m.type}${hint ? ` — ${hint}` : ''}${m.is_default ? ` (${t('Default')})` : ''}`,
        };
    }),
);

const form = useForm({
    withdrawal_method_id: defaultMethod.value?.id || '',
    amount: props.settings?.min_amount || 50,
});

const numericAmount = computed(() => Math.max(0, Number(form.amount) || 0));
const estimatedFee = computed(() => {
    const feeVal = Number(props.settings?.fee || 0);
    if (feeVal <= 0 || numericAmount.value <= 0) {
        return 0;
    }
    if (props.settings?.fee_type === 'percent' || props.settings?.fee_type === 'percentage') {
        return Number(((numericAmount.value * feeVal) / 100).toFixed(2));
    }
    return feeVal;
});
const estimatedNet = computed(() => Math.max(0, Number((numericAmount.value - estimatedFee.value).toFixed(2))));

function submit() {
    form.post(route('vendor.withdrawals.store'));
}
</script>

<template>
    <Head :title="t('Withdraw Money')" />

    <div>
        <PageHeader
            :title="t('Withdraw Money')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Withdrawals'), url: route('vendor.withdrawals.index') },
                { label: t('Withdraw Money') },
            ]"
        />

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card mb-0 border-start border-4 border-success">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Available Balance') }}</div>
                        <div class="fs-4 fw-bold text-success">{{ formatMoney(wallet.balance || 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card mb-0 border-start border-4 border-warning">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Pending Balance') }}</div>
                        <div class="fs-4 fw-bold text-warning">{{ formatMoney(wallet.pending_balance || 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card mb-0 border-start border-4 border-info">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Minimum Withdrawal') }}</div>
                        <div class="fs-4 fw-bold">{{ formatMoney(settings.min_amount || 0) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="!methodList.length" class="alert alert-warning d-flex justify-content-between align-items-center">
            <span>{{ t('You have not configured any payout methods yet.') }}</span>
            <Link :href="route('vendor.withdrawal.setting')" class="btn btn-sm btn-warning">{{ t('Add Payout Method') }}</Link>
        </div>

        <form v-else @submit.prevent="submit" class="row g-3">
            <div class="col-lg-7">
                <Card :title="t('Withdrawal Request')">
                    <SelectInput
                        v-model="form.withdrawal_method_id"
                        :label="t('Payout Method')"
                        :options="methodOptions"
                        :error="form.errors.withdrawal_method_id"
                        required
                    />
                    <TextInput
                        v-model="form.amount"
                        type="number"
                        step="0.01"
                        :min="settings.min_amount || 0.01"
                        :max="wallet.balance || undefined"
                        :label="t('Amount')"
                        :error="form.errors.amount"
                        required
                    />
                    <FormActions
                        :processing="form.processing"
                        :submit-label="t('Submit Request')"
                        :cancel-url="route('vendor.withdrawals.index')"
                    />
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Payout Summary')">
                    <dl class="row mb-0 small">
                        <dt class="col-6 text-muted">{{ t('Requested Amount') }}</dt>
                        <dd class="col-6 text-end fw-semibold">{{ formatMoney(numericAmount) }}</dd>
                        <dt class="col-6 text-muted">
                            {{ t('Withdrawal Fee') }}
                            <span v-if="settings.fee > 0" class="text-muted">
                                ({{ settings.fee_type === 'percent' || settings.fee_type === 'percentage' ? `${settings.fee}%` : formatMoney(settings.fee) }})
                            </span>
                        </dt>
                        <dd class="col-6 text-end text-danger">-{{ formatMoney(estimatedFee) }}</dd>
                        <dt class="col-6 fw-bold border-top pt-2 fs-6">{{ t('Estimated Net') }}</dt>
                        <dd class="col-6 text-end fw-bold border-top pt-2 fs-6 text-success">{{ formatMoney(estimatedNet) }}</dd>
                    </dl>
                </Card>
            </div>
        </form>
    </div>
</template>
