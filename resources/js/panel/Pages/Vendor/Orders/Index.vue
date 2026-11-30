<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    sub_orders: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        per_page: 20,
    },
    'vendor.orders.index',
);

const columns = [
    { key: 'number', label: t('Sub-Order #'), sortable: true },
    { key: 'customer', label: t('Customer') },
    { key: 'items_count', label: t('Items') },
    { key: 'totals', label: t('Total / Earning'), sortable: true },
    { key: 'status', label: t('Status') },
    { key: 'placed_at', label: t('Date') },
];
</script>

<template>
    <Head :title="t('Orders')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Orders')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Orders') }]" />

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
            <li v-for="st in options.statuses || []" :key="st.id" class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3"
                    :class="String(queryFilters.status) === String(st.id) ? 'active' : 'bg-white border text-dark'"
                    @click="queryFilters.status = String(st.id)"
                >
                    {{ st.name }}
                </button>
            </li>
        </ul>

        <DataTable :items="sub_orders" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-number="{ row }">
                <Link :href="route('vendor.orders.show', row.number)" class="fw-semibold text-decoration-none">
                    {{ row.number }}
                </Link>
                <div class="small text-muted">{{ row.order_number }}</div>
            </template>

            <template #cell-customer="{ row }">
                <div>{{ row.customer?.name || '-' }}</div>
                <div class="small text-muted">{{ row.customer?.phone || row.customer?.email || '' }}</div>
            </template>

            <template #cell-items_count="{ row }">
                {{ row.items?.length || 0 }} {{ t('items') }}
            </template>

            <template #cell-totals="{ row }">
                <div class="fw-semibold">{{ formatMoney(row.totals?.grand_total || 0) }}</div>
                <div class="small text-success">{{ t('Earn') }}: {{ formatMoney(row.totals?.vendor_earning || 0) }}</div>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge v-if="row.status" :value="row.status.type || 'info'" :label="row.status.name" :color="row.status.color || 'secondary'" />
                <span v-else class="text-muted">-</span>
            </template>

            <template #cell-placed_at="{ row }">
                <span class="small text-muted">{{ row.placed_at ? new Date(row.placed_at).toLocaleString() : '-' }}</span>
            </template>

            <template #actions="{ row }">
                <RowActions
                    :actions="[
                        { label: t('Manage'), href: route('vendor.orders.show', row.number), icon: 'feather icon-eye' },
                    ]"
                />
            </template>
        </DataTable>
    </div>
</template>
