<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';

const props = defineProps({
    orders: { type: Object, required: true },
    status_counts: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [], payment_statuses: [], vendors: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        payment_status: props.filters?.payment_status || '',
        vendor_id: props.filters?.vendor_id || '',
        date_from: props.filters?.date_from || '',
        date_to: props.filters?.date_to || '',
        per_page: 25,
    },
    'admin.orders.index',
);

const columns = [
    { key: 'number', label: t('Order #'), sortable: true },
    { key: 'customer_name', label: t('Customer') },
    { key: 'grand_total', label: t('Total'), sortable: true },
    { key: 'payment_status', label: t('Payment') },
    { key: 'status', label: t('Status') },
    { key: 'placed_at', label: t('Date'), sortable: true },
];

function selectStatusTab(statusId) {
    queryFilters.status = statusId ? String(statusId) : '';
}

async function destroyOrder(row) {
    const ok = await confirm({
        title: t('Delete Order'),
        text: t('Delete order :number?', { number: row.number }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.orders.destroy', row.number), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Orders')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Orders')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Orders') }]">
            <template #actions>
                <Link :href="route('admin.orders.create')" class="btn btn-sm btn-primary">+ {{ t('Create Order') }}</Link>
            </template>
        </PageHeader>

        <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            <li class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3"
                    :class="!queryFilters.status ? 'active' : 'bg-white border'"
                    @click="selectStatusTab('')"
                >
                    {{ t('All') }}
                </button>
            </li>
            <li v-for="st in status_counts" :key="st.id" class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3 d-flex align-items-center gap-1"
                    :class="String(queryFilters.status) === String(st.id) ? 'active' : 'bg-white border text-dark'"
                    @click="selectStatusTab(st.id)"
                >
                    <span>{{ st.name }}</span>
                    <span class="badge bg-secondary-subtle text-dark">{{ st.count }}</span>
                </button>
            </li>
        </ul>

        <div class="row g-2 mb-3">
            <div class="col-md-3 col-6">
                <TextInput v-model="queryFilters.date_from" type="date" :label="t('From Date')" />
            </div>
            <div class="col-md-3 col-6">
                <TextInput v-model="queryFilters.date_to" type="date" :label="t('To Date')" />
            </div>
        </div>

        <DataTable
            :items="orders"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'payment_status', label: t('Payment'), options: options.payment_statuses || [] },
                { key: 'vendor_id', label: t('Vendor'), options: (options.vendors || []).map((v) => ({ value: v.id, label: v.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-number="{ row }">
                <Link :href="route('admin.orders.show', row.number)" class="fw-semibold text-decoration-none">
                    {{ row.number }}
                </Link>
                <div class="small text-muted text-capitalize">{{ row.channel }}</div>
            </template>

            <template #cell-customer_name="{ row }">
                <div>{{ row.customer_name }}</div>
                <div class="small text-muted">{{ row.customer_phone || row.customer_email }}</div>
            </template>

            <template #cell-grand_total="{ row }">
                <span class="fw-semibold">{{ formatMoney(row.grand_total) }}</span>
            </template>

            <template #cell-payment_status="{ row }">
                <StatusBadge
                    :value="row.payment_status"
                    :label="row.payment_status_label || row.payment_status"
                    :color="row.payment_status === 'paid' ? 'success' : row.payment_status === 'refunded' ? 'info' : 'warning'"
                />
                <div class="small text-muted text-uppercase">{{ row.payment_method }}</div>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge
                    v-if="row.status"
                    :value="row.status.name"
                    :label="row.status.name"
                    :color="row.status.color || 'secondary'"
                />
            </template>

            <template #cell-placed_at="{ row }">
                {{ row.placed_at ? new Date(row.placed_at).toLocaleDateString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions
                    :view-url="route('admin.orders.show', row.number)"
                    :extra-actions="[
                        {
                            label: t('Invoice PDF'),
                            icon: 'feather icon-file-text',
                            onClick: () => window.open(route('admin.orders.invoice', row.number), '_blank'),
                        },
                    ]"
                    @delete="destroyOrder(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
