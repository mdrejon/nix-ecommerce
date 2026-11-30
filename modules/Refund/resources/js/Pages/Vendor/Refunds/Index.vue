<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    refunds: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const statuses = [
    { value: '', label: t('All') },
    { value: 'requested', label: t('Requested') },
    { value: 'vendor_accepted', label: t('Vendor Accepted') },
    { value: 'vendor_declined', label: t('Vendor Declined') },
    { value: 'approved', label: t('Approved') },
    { value: 'refunded', label: t('Refunded') },
    { value: 'rejected', label: t('Rejected') },
];

const columns = [
    { key: 'number', label: t('Refund #') },
    { key: 'order_item', label: t('Item') },
    { key: 'customer', label: t('Customer') },
    { key: 'amount', label: t('Amount') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Requested') },
];

function setStatus(status) {
    router.get(route('vendor.refunds.index'), status ? { status } : {}, { preserveState: true, replace: true });
}
</script>

<template>
    <Head :title="t('Refund Requests')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Refund Requests')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Refunds') }]" />

        <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            <li v-for="st in statuses" :key="st.value" class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3"
                    :class="(filters?.status || '') === st.value ? 'active' : 'bg-white border text-dark'"
                    @click="setStatus(st.value)"
                >
                    {{ st.label }}
                </button>
            </li>
        </ul>

        <DataTable :items="refunds" :columns="columns" :searchable="false">
            <template #cell-number="{ row }">
                <Link :href="route('vendor.refunds.show', row.number)" class="fw-semibold text-decoration-none">{{ row.number }}</Link>
                <div class="small text-muted">{{ row.order?.number }}</div>
            </template>

            <template #cell-order_item="{ row }">
                <div>{{ row.order_item?.product_name || '-' }}</div>
                <div class="small text-muted">x{{ row.qty }}</div>
            </template>

            <template #cell-customer="{ row }">
                <div>{{ row.customer?.name || '-' }}</div>
                <div class="small text-muted">{{ row.customer?.email || '' }}</div>
            </template>

            <template #cell-amount="{ row }">
                <span class="fw-semibold">{{ formatMoney(row.amount) }}</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                <span class="small text-muted">{{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}</span>
            </template>

            <template #actions="{ row }">
                <RowActions
                    :actions="[
                        { label: t('View'), href: route('vendor.refunds.show', row.number), icon: 'feather icon-eye' },
                    ]"
                />
            </template>
        </DataTable>
    </div>
</template>
