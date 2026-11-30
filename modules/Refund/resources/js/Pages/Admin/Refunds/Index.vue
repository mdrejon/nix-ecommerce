<script setup>
import { Head } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    refunds: { type: Object, required: true },
    status_counts: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        per_page: 20,
    },
    'admin.refunds.index',
);

const columns = [
    { key: 'number', label: t('Refund #') },
    { key: 'order_item', label: t('Item') },
    { key: 'customer', label: t('Customer') },
    { key: 'amount', label: t('Amount') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Requested') },
];
</script>

<template>
    <Head :title="t('Refund Requests')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Refund Requests')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Refunds') }]" />

        <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            <li class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3"
                    :class="!queryFilters.status ? 'active' : 'bg-white border'"
                    @click="queryFilters.status = ''"
                >
                    {{ t('All') }}
                </button>
            </li>
            <li v-for="st in statuses" :key="st.value" class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3 d-flex align-items-center gap-1"
                    :class="queryFilters.status === st.value ? 'active' : 'bg-white border text-dark'"
                    @click="queryFilters.status = st.value"
                >
                    <span>{{ st.label }}</span>
                    <span class="badge bg-secondary-subtle text-dark">{{ status_counts?.[st.value] ?? 0 }}</span>
                </button>
            </li>
        </ul>

        <DataTable :items="refunds" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-number="{ row }">
                <div class="fw-semibold">{{ row.number }}</div>
                <div v-if="row.order?.number" class="small text-muted">{{ t('Order') }}: {{ row.order.number }}</div>
            </template>

            <template #cell-order_item="{ row }">
                <div>{{ row.order_item?.product_name || '-' }}</div>
                <div v-if="row.reason?.name" class="small text-muted">{{ row.reason.name }} (x{{ row.qty }})</div>
            </template>

            <template #cell-customer="{ row }">
                <div>{{ row.customer?.name || '-' }}</div>
                <div v-if="row.vendor?.name" class="small text-muted">{{ row.vendor.name }}</div>
            </template>

            <template #cell-amount="{ row }">
                <span class="fw-semibold">{{ formatMoney(row.amount) }}</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.refunds.edit', row.number)" />
            </template>
        </DataTable>
    </div>
</template>
