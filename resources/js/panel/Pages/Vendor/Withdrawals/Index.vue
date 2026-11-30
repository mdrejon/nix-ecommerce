<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

useLegacyStyles(['themes/panel/dist/css/withdrawal.min.css']);

defineProps({
    wallet: { type: Object, required: true },
    withdrawals: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const columns = [
    { key: 'number', label: t('Request #'), sortable: true },
    { key: 'method_type_label', label: t('Method') },
    { key: 'amount', label: t('Amount'), sortable: true },
    { key: 'fee', label: t('Fee / Net') },
    { key: 'payout_reference', label: t('Reference') },
    { key: 'status', label: t('Status'), sortable: true },
    { key: 'created_at', label: t('Requested'), sortable: true },
];
</script>

<template>
    <Head :title="t('Withdrawals')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Withdrawals')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Withdrawals') }]">
            <template #actions>
                <Link :href="route('vendor.withdrawal.setting')" class="btn btn-sm btn-outline-secondary me-2">
                    <i class="feather icon-settings me-1" />{{ t('Payout Methods') }}
                </Link>
                <Link :href="route('vendor.withdraw.money')" class="btn btn-sm btn-primary">
                    + {{ t('Withdraw Money') }}
                </Link>
            </template>
        </PageHeader>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card mb-0 border-start border-4 border-success">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Available to Withdraw') }}</div>
                        <div class="fs-4 fw-bold text-success">{{ formatMoney(wallet.balance || 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-0 border-start border-4 border-warning">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Pending Balance') }}</div>
                        <div class="fs-4 fw-bold text-warning">{{ formatMoney(wallet.pending_balance || 0) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <DataTable :items="withdrawals" :columns="columns" :searchable="false">
            <template #cell-number="{ row }">
                <code class="fw-semibold">{{ row.number }}</code>
            </template>

            <template #cell-amount="{ row }">
                <span class="fw-semibold">{{ formatMoney(row.amount) }}</span>
            </template>

            <template #cell-fee="{ row }">
                <div class="small text-muted">{{ t('Fee') }}: {{ formatMoney(row.fee || 0) }}</div>
                <div class="small fw-semibold text-success">{{ t('Net') }}: {{ formatMoney(row.net_amount || row.amount) }}</div>
            </template>

            <template #cell-payout_reference="{ row }">
                <span class="small">{{ row.payout_reference || row.admin_note || '-' }}</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                <span class="small text-muted">{{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}</span>
            </template>
        </DataTable>
    </div>
</template>
