<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

useLegacyStyles(['themes/panel/dist/css/withdrawal-edit-admin.min.css']);

const props = defineProps({
    withdrawal: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const form = useForm({
    action: 'paid',
    payout_reference: props.withdrawal.payout_reference || '',
    admin_note: props.withdrawal.admin_note || '',
});

async function submitAction(action) {
    const isReject = action === 'reject';
    const ok = await confirm({
        title: isReject ? t('Reject Withdrawal') : t('Approve & Mark Paid'),
        text: isReject
            ? t('Reject withdrawal :number and refund the wallet balance?', { number: props.withdrawal.number })
            : t('Mark withdrawal :number as paid?', { number: props.withdrawal.number }),
        confirmText: isReject ? t('Reject') : t('Mark Paid'),
        danger: isReject,
    });
    if (!ok) {
        return;
    }
    form.action = action;
    form.put(route('admin.withdrawals.update', props.withdrawal.id));
}
</script>

<template>
    <Head :title="`${t('Withdrawal')} ${withdrawal.number}`" />

    <div>
        <PageHeader
            :title="`${t('Withdrawal')} ${withdrawal.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Withdrawals'), url: route('admin.withdrawals.index') },
                { label: withdrawal.number },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Request Summary')">
                    <dl class="row mb-0 small">
                        <dt class="col-4 text-muted">{{ t('Status') }}</dt>
                        <dd class="col-8">
                            <StatusBadge :value="withdrawal.status" :label="withdrawal.status_label" :color="withdrawal.status_color || 'secondary'" />
                        </dd>
                        <dt class="col-4 text-muted">{{ t('Vendor / User') }}</dt>
                        <dd class="col-8 fw-semibold">{{ withdrawal.vendor?.name || withdrawal.user?.name }}</dd>
                        <dt class="col-4 text-muted">{{ t('Amount') }}</dt>
                        <dd class="col-8 fw-bold fs-6">{{ formatMoney(withdrawal.amount) }}</dd>
                        <dt class="col-4 text-muted">{{ t('Fee') }}</dt>
                        <dd class="col-8">{{ formatMoney(withdrawal.fee) }}</dd>
                        <dt class="col-4 text-muted">{{ t('Net Payout') }}</dt>
                        <dd class="col-8 fw-semibold text-success">{{ formatMoney(withdrawal.net_amount) }}</dd>
                        <dt class="col-4 text-muted">{{ t('Method') }}</dt>
                        <dd class="col-8">{{ withdrawal.method_type_label || withdrawal.method_type }}</dd>
                    </dl>

                    <div v-if="Object.keys(withdrawal.method_details || {}).length" class="border-top pt-3 mt-3 small">
                        <div class="fw-semibold mb-1">{{ t('Payout Account Details') }}</div>
                        <div v-for="(val, key) in withdrawal.method_details" :key="key" class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted text-capitalize">{{ String(key).replaceAll('_', ' ') }}</span>
                            <span class="fw-medium">{{ val }}</span>
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Process Withdrawal')">
                    <TextInput
                        v-model="form.payout_reference"
                        :label="t('Payout / Bank Reference')"
                        :error="form.errors.payout_reference"
                    />
                    <TextArea
                        v-model="form.admin_note"
                        :label="t('Admin Note (required if rejecting)')"
                        :rows="3"
                        :error="form.errors.admin_note"
                    />

                    <div class="d-flex gap-2 mt-3">
                        <button
                            type="button"
                            class="btn btn-success"
                            :disabled="form.processing"
                            @click="submitAction('paid')"
                        >
                            {{ t('Approve & Mark Paid') }}
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline-danger"
                            :disabled="form.processing"
                            @click="submitAction('reject')"
                        >
                            {{ t('Reject & Refund Balance') }}
                        </button>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
