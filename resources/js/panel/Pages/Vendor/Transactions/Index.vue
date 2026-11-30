<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    wallet: { type: Object, required: true },
    transactions: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        type: props.filters?.type || '',
        per_page: 25,
    },
    'vendor.transactions.index',
);

const typeOptions = [
    { value: 'vendor_earning', label: t('Vendor Earning') },
    { value: 'earning_release', label: t('Earning Release') },
    { value: 'commission', label: t('Commission') },
    { value: 'withdrawal', label: t('Withdrawal') },
    { value: 'withdrawal_reversal', label: t('Withdrawal Reversal') },
    { value: 'refund_debit', label: t('Refund Debit') },
    { value: 'adjustment', label: t('Adjustment') },
];

const columns = [
    { key: 'number', label: t('Ref #'), sortable: true },
    { key: 'type', label: t('Type') },
    { key: 'description', label: t('Description') },
    { key: 'amount', label: t('Amount'), sortable: true },
    { key: 'balance_after', label: t('Balance After') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date'), sortable: true },
];
</script>

<template>
    <Head :title="t('Transactions')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Transactions')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Transactions') }]">
            <template #actions>
                <Link :href="route('vendor.withdraw.money')" class="btn btn-sm btn-primary">
                    <i class="feather icon-credit-card me-1" />{{ t('Withdraw Money') }}
                </Link>
            </template>
        </PageHeader>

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
                        <div class="small text-muted">{{ t('Wallet Currency') }}</div>
                        <div class="fs-4 fw-bold">{{ wallet.currency || 'USD' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <DataTable
            :items="transactions"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'type', label: t('Type'), options: typeOptions }]"
            @reset="reset"
        >
            <template #cell-number="{ row }">
                <code class="fw-semibold">{{ row.number }}</code>
            </template>

            <template #cell-type="{ row }">
                <StatusBadge :value="row.type" :label="row.type_label" :color="row.type_color || 'secondary'" />
            </template>

            <template #cell-description="{ row }">
                <span class="small">{{ row.description || '-' }}</span>
            </template>

            <template #cell-amount="{ row }">
                <span class="fw-semibold" :class="row.direction === 'credit' ? 'text-success' : 'text-danger'">
                    {{ row.direction === 'credit' ? '+' : '-' }}{{ formatMoney(row.amount) }}
                </span>
            </template>

            <template #cell-balance_after="{ row }">
                <span class="small text-muted">{{ row.balance_after !== null ? formatMoney(row.balance_after) : '-' }}</span>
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
